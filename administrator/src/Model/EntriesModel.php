<?php

namespace SMC\Component\Arbeitsstunden\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;
use SMC\Component\Arbeitsstunden\Administrator\Helper\MemberGroupHelper;

class EntriesModel extends ListModel
{
	protected function populateState($ordering = 'a.entry_date', $direction = 'DESC'): void
	{
		parent::populateState($ordering, $direction);
		$this->setState('list.limit', 50);
		$app = Factory::getApplication();
		$year = (int) $app->input->getInt('year', (int) date('Y'));
		$this->setState('filter.year', $year > 0 ? $year : (int) date('Y'));
	}

	protected function getListQuery()
	{
		$db = Factory::getDbo();
		$groupId = MemberGroupHelper::getGroupId($db);
		$query = $db->getQuery(true)
			->select(['a.*', $db->quoteName('u.name', 'user_name')])
			->from($db->quoteName('#__arbeitsstunden_entries', 'a'))
			->join('LEFT', $db->quoteName('#__users', 'u') . ' ON ' . $db->quoteName('u.id') . ' = ' . $db->quoteName('a.user_id'))
			->join('INNER', $db->quoteName('#__user_usergroup_map', 'member_map')
				. ' ON ' . $db->quoteName('member_map.user_id') . ' = ' . $db->quoteName('a.user_id')
				. ' AND ' . $db->quoteName('member_map.group_id') . ' = ' . $groupId)
			->order($db->quoteName('a.entry_date') . ' DESC, ' . $db->quoteName('a.id') . ' DESC');

		$year = (int) $this->getState('filter.year', (int) date('Y'));
		$query->where($db->quoteName('a.entry_date') . ' >= ' . $db->quote($year . '-01-01'))
			->where($db->quoteName('a.entry_date') . ' <= ' . $db->quote($year . '-12-31'));

		return $query;
	}

	public function getAnnualTotals(): array
	{
		$db = Factory::getDbo();
		$groupId = MemberGroupHelper::getGroupId($db);
		$year = (int) $this->getState('filter.year', (int) date('Y'));
		$params = \Joomla\CMS\Component\ComponentHelper::getParams('com_arbeitsstunden');
		$query = $db->getQuery(true)
			->select([
				$db->quote((string) $year) . ' AS ' . $db->quoteName('year'),
				$db->quoteName('u.id', 'user_id'),
				$db->quoteName('u.name', 'user_name'),
				'COALESCE(SUM(' . $db->quoteName('a.hours') . '), 0) AS ' . $db->quoteName('total_hours'),
				'COALESCE(' . $db->quoteName('ms.exempt') . ', 0) AS ' . $db->quoteName('exempt'),
				'COALESCE(' . $db->quoteName('s.settled') . ', 0) AS ' . $db->quoteName('settled'),
			])
			->from($db->quoteName('#__users', 'u'))
			->join('INNER', $db->quoteName('#__user_usergroup_map', 'member_map')
				. ' ON ' . $db->quoteName('member_map.user_id') . ' = ' . $db->quoteName('u.id')
				. ' AND ' . $db->quoteName('member_map.group_id') . ' = ' . $groupId)
			->join('LEFT', $db->quoteName('#__arbeitsstunden_entries', 'a') . ' ON ' . $db->quoteName('a.user_id') . ' = ' . $db->quoteName('u.id')
				. ' AND ' . $db->quoteName('a.entry_date') . ' >= ' . $db->quote($year . '-01-01')
				. ' AND ' . $db->quoteName('a.entry_date') . ' <= ' . $db->quote($year . '-12-31'))
			->join('LEFT', $db->quoteName('#__arbeitsstunden_member_settings', 'ms') . ' ON ' . $db->quoteName('ms.user_id') . ' = ' . $db->quoteName('u.id'))
			->join('LEFT', $db->quoteName('#__arbeitsstunden_settlements', 's') . ' ON ' . $db->quoteName('s.user_id') . ' = ' . $db->quoteName('u.id')
				. ' AND ' . $db->quoteName('s.year') . ' = ' . $year)
			->where($db->quoteName('u.block') . ' = 0')
			->group([$db->quoteName('u.id'), $db->quoteName('u.name'), $db->quoteName('ms.exempt'), $db->quoteName('s.settled')])
			->order($db->quoteName('u.name') . ' ASC');
		$db->setQuery($query);
		$totals = $db->loadObjectList();
		$required = (float) $params->get('required_hours', 0);
		$cost = (float) $params->get('cost_per_missing_hour', 0);
		$ageExemptions = $this->getAgeExemptions(array_map(static function ($total) {
			return (int) $total->user_id;
		}, $totals), $year, $params);

		foreach ($totals as $total) {
			$total->age_exempt = isset($ageExemptions[(int) $total->user_id]);
			$total->age = $total->age_exempt ? $ageExemptions[(int) $total->user_id] : null;
			$total->exempt = (int) $total->exempt === 1 || $total->age_exempt ? 1 : 0;
			$total->required_hours = $required;
			$total->missing_hours = (int) $total->exempt === 1 ? 0 : max(0, $required - (float) $total->total_hours);
			$total->cost = $total->missing_hours * $cost;
		}

		return $totals;
	}

	public function getAvailableYears(): array
	{
		$db = Factory::getDbo();
		$groupId = MemberGroupHelper::getGroupId($db);
		$query = $db->getQuery(true)
			->select('DISTINCT YEAR(' . $db->quoteName('a.entry_date') . ') AS ' . $db->quoteName('year'))
			->from($db->quoteName('#__arbeitsstunden_entries', 'a'))
			->join('INNER', $db->quoteName('#__user_usergroup_map', 'member_map')
				. ' ON ' . $db->quoteName('member_map.user_id') . ' = ' . $db->quoteName('a.user_id')
				. ' AND ' . $db->quoteName('member_map.group_id') . ' = ' . $groupId)
			->order($db->quoteName('year') . ' DESC');
		$db->setQuery($query);
		$years = array_map('intval', $db->loadColumn());
		$query = $db->getQuery(true)
			->select('DISTINCT ' . $db->quoteName('s.year'))
			->from($db->quoteName('#__arbeitsstunden_settlements', 's'))
			->join('INNER', $db->quoteName('#__user_usergroup_map', 'settlement_map')
				. ' ON ' . $db->quoteName('settlement_map.user_id') . ' = ' . $db->quoteName('s.user_id')
				. ' AND ' . $db->quoteName('settlement_map.group_id') . ' = ' . $groupId)
			->order($db->quoteName('s.year') . ' DESC');
		$db->setQuery($query);
		$settlementYears = array_map('intval', $db->loadColumn());
		$years = array_values(array_unique(array_merge($years, $settlementYears)));
		$current = (int) date('Y');

		if (!in_array($current, $years, true)) {
			$years[] = $current;
		}

		rsort($years);

		return $years;
	}

	public function isSettled(int $userId, int $year): bool
	{
		$db = Factory::getDbo();
		$query = $db->getQuery(true)
			->select($db->quoteName('settled'))
			->from($db->quoteName('#__arbeitsstunden_settlements'))
			->where($db->quoteName('user_id') . ' = ' . $userId)
			->where($db->quoteName('year') . ' = ' . $year);
		$db->setQuery($query);

		return (bool) $db->loadResult();
	}

	public function getUsersWithExemptions(): array
	{
		$db = Factory::getDbo();
		$groupId = MemberGroupHelper::getGroupId($db);
		$query = $db->getQuery(true)
			->select([$db->quoteName('u.id'), $db->quoteName('u.name'), 'COALESCE(' . $db->quoteName('ms.exempt') . ', 0) AS ' . $db->quoteName('exempt')])
			->from($db->quoteName('#__users', 'u'))
			->join('INNER', $db->quoteName('#__user_usergroup_map', 'member_map')
				. ' ON ' . $db->quoteName('member_map.user_id') . ' = ' . $db->quoteName('u.id')
				. ' AND ' . $db->quoteName('member_map.group_id') . ' = ' . $groupId)
			->join('LEFT', $db->quoteName('#__arbeitsstunden_member_settings', 'ms') . ' ON ' . $db->quoteName('ms.user_id') . ' = ' . $db->quoteName('u.id'))
			->where($db->quoteName('u.block') . ' = 0')
			->order($db->quoteName('u.name') . ' ASC');
		$db->setQuery($query);
		$members = $db->loadObjectList();
		$params = \Joomla\CMS\Component\ComponentHelper::getParams('com_arbeitsstunden');
		$year = (int) $this->getState('filter.year', (int) date('Y'));
		$ageExemptions = $this->getAgeExemptions(array_map(static function ($member) {
			return (int) $member->id;
		}, $members), $year, $params);

		foreach ($members as $member) {
			$member->age_exempt = isset($ageExemptions[(int) $member->id]);
			$member->age = $member->age_exempt ? $ageExemptions[(int) $member->id] : null;
		}

		return $members;
	}

	private function getAgeExemptions(array $userIds, int $year, $params): array
	{
		$underAge = (int) $params->get('exempt_under_age', 0);
		$overAge = (int) $params->get('exempt_over_age', 0);
		$userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static function ($userId) {
			return $userId > 0;
		})));

		if (($underAge < 1 && $overAge < 1) || !$userIds) {
			return [];
		}

		$db = Factory::getDbo();
		$fieldQuery = $db->getQuery(true)
			->select($db->quoteName('id'))
			->from($db->quoteName('#__fields'))
			->where($db->quoteName('context') . ' = ' . $db->quote('com_users.user'))
			->where($db->quoteName('name') . ' = ' . $db->quote('geburtsdatum'))
			->where($db->quoteName('state') . ' = 1');
		$db->setQuery($fieldQuery);
		$fieldId = (int) $db->loadResult();

		if (!$fieldId) {
			throw new \RuntimeException('Das veröffentlichte Joomla-Benutzerfeld „Geburtsdatum“ (Name: geburtsdatum) wurde nicht gefunden.');
		}

		$query = $db->getQuery(true)
			->select([$db->quoteName('item_id'), $db->quoteName('value')])
			->from($db->quoteName('#__fields_values'))
			->where($db->quoteName('field_id') . ' = ' . $fieldId)
			->where($db->quoteName('item_id') . ' IN (' . implode(',', $userIds) . ')');
		$db->setQuery($query);
		$birthdates = $db->loadObjectList();
		$referenceDate = new \DateTimeImmutable(sprintf('%04d-12-31', $year));
		$exemptions = [];

		foreach ($birthdates as $birthdate) {
			$value = (string) $birthdate->value;
			$date = $this->parseBirthdate($value);

			if (!$date || $date > $referenceDate) {
				continue;
			}

			$age = $date->diff($referenceDate)->y;

			if (($underAge > 0 && $age < $underAge) || ($overAge > 0 && $age > $overAge)) {
				$exemptions[(int) $birthdate->item_id] = $age;
			}
		}

		return $exemptions;
	}

	private function parseBirthdate(string $value): ?\DateTimeImmutable
	{
		$formats = [
			'!Y-m-d' => 'Y-m-d',
			'!d.m.Y' => 'd.m.Y',
			'!Y-m-d H:i:s' => 'Y-m-d H:i:s',
			'!d.m.Y H:i:s' => 'd.m.Y H:i:s',
		];

		foreach ($formats as $format => $roundTripFormat) {
			$date = \DateTimeImmutable::createFromFormat($format, $value);

			if ($date && $date->format($roundTripFormat) === $value) {
				return $date;
			}
		}

		return null;
	}

	public function setExemptions(array $userIds): void
	{
		$db = Factory::getDbo();
		$groupId = MemberGroupHelper::getGroupId($db);
		$userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static function ($userId) {
			return $userId > 0;
		})));

		foreach ($userIds as $userId) {
			if (!MemberGroupHelper::isMember($db, $userId, $groupId)) {
				throw new \RuntimeException('Befreiungen können nur für Benutzer aus der Gruppe "Mitglieder" verwaltet werden.');
			}
		}

		$query = $db->getQuery(true)
			->update($db->quoteName('#__arbeitsstunden_member_settings'))
			->set($db->quoteName('exempt') . ' = 0')
			->where($db->quoteName('user_id') . ' IN (SELECT ' . $db->quoteName('user_id')
				. ' FROM ' . $db->quoteName('#__user_usergroup_map')
				. ' WHERE ' . $db->quoteName('group_id') . ' = ' . $groupId . ')');
		$db->setQuery($query)->execute();

		foreach ($userIds as $userId) {
			$query = $db->getQuery(true)
				->select('1')
				->from($db->quoteName('#__arbeitsstunden_member_settings'))
				->where($db->quoteName('user_id') . ' = ' . $userId);
			$db->setQuery($query);

			if ($db->loadResult()) {
				$query = $db->getQuery(true)
					->update($db->quoteName('#__arbeitsstunden_member_settings'))
					->set($db->quoteName('exempt') . ' = 1')
					->where($db->quoteName('user_id') . ' = ' . $userId);
			} else {
				$query = $db->getQuery(true)
					->insert($db->quoteName('#__arbeitsstunden_member_settings'))
					->columns([$db->quoteName('user_id'), $db->quoteName('exempt')])
					->values($userId . ',1');
			}

			$db->setQuery($query)->execute();
		}
	}
}
