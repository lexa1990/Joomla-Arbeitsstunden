<?php

namespace SMC\Component\Arbeitsstunden\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Model\ListModel;

class ArbeitsstundenModel extends ListModel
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
		$user = Factory::getApplication()->getIdentity();
		$query = $db->getQuery(true)
			->select(['a.*', $db->quoteName('u.name', 'user_name')])
			->from($db->quoteName('#__arbeitsstunden_entries', 'a'))
			->join('LEFT', $db->quoteName('#__users', 'u') . ' ON ' . $db->quoteName('u.id') . ' = ' . $db->quoteName('a.user_id'))
			->order($db->quoteName('a.entry_date') . ' DESC, ' . $db->quoteName('a.id') . ' DESC');

		$year = (int) $this->getState('filter.year', (int) date('Y'));
		$query->where($db->quoteName('a.entry_date') . ' >= ' . $db->quote($year . '-01-01'))
			->where($db->quoteName('a.entry_date') . ' <= ' . $db->quote($year . '-12-31'));

		if (!$this->canManageEntries($user)) {
			$query->where($db->quoteName('a.user_id') . ' = ' . (int) $user->id);
		}

		return $query;
	}

	public function getAnnualTotals(): array
	{
		$db = Factory::getDbo();
		$user = Factory::getApplication()->getIdentity();
		$year = (int) $this->getState('filter.year', (int) date('Y'));
		$params = ComponentHelper::getParams('com_arbeitsstunden');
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
			->join('LEFT', $db->quoteName('#__arbeitsstunden_entries', 'a') . ' ON ' . $db->quoteName('a.user_id') . ' = ' . $db->quoteName('u.id')
				. ' AND ' . $db->quoteName('a.entry_date') . ' >= ' . $db->quote($year . '-01-01')
				. ' AND ' . $db->quoteName('a.entry_date') . ' <= ' . $db->quote($year . '-12-31'))
			->join('LEFT', $db->quoteName('#__arbeitsstunden_member_settings', 'ms') . ' ON ' . $db->quoteName('ms.user_id') . ' = ' . $db->quoteName('u.id'))
			->join('LEFT', $db->quoteName('#__arbeitsstunden_settlements', 's') . ' ON ' . $db->quoteName('s.user_id') . ' = ' . $db->quoteName('u.id')
				. ' AND ' . $db->quoteName('s.year') . ' = ' . $year)
			->where($db->quoteName('u.block') . ' = 0')
			->group([$db->quoteName('u.id'), $db->quoteName('u.name'), $db->quoteName('ms.exempt'), $db->quoteName('s.settled')])
			->order($db->quoteName('u.name') . ' ASC');

		if (!$this->canViewAllTotals($user)) {
			$query->where($db->quoteName('u.id') . ' = ' . (int) $user->id);
		}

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

	public function getAvailableYears(): array
	{
		$db = Factory::getDbo();
		$query = $db->getQuery(true)
			->select('DISTINCT YEAR(' . $db->quoteName('entry_date') . ') AS ' . $db->quoteName('year'))
			->from($db->quoteName('#__arbeitsstunden_entries'))
			->order($db->quoteName('year') . ' DESC');
		$db->setQuery($query);
		$years = array_map('intval', $db->loadColumn());
		$query = $db->getQuery(true)
			->select('DISTINCT ' . $db->quoteName('year'))
			->from($db->quoteName('#__arbeitsstunden_settlements'))
			->order($db->quoteName('year') . ' DESC');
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

	public function setSettlement(int $userId, int $year, bool $settled, int $settledBy): void
	{
		$db = Factory::getDbo();
		$query = $db->getQuery(true)
			->select('1')
			->from($db->quoteName('#__arbeitsstunden_settlements'))
			->where($db->quoteName('user_id') . ' = ' . $userId)
			->where($db->quoteName('year') . ' = ' . $year);
		$db->setQuery($query);

		if ($db->loadResult()) {
			$query = $db->getQuery(true)
				->update($db->quoteName('#__arbeitsstunden_settlements'))
				->set($db->quoteName('settled') . ' = ' . (int) $settled)
				->set($db->quoteName('settled_by') . ' = ' . $settledBy)
				->set($db->quoteName('settled_at') . ' = ' . ($settled ? $db->quote(Factory::getDate()->toSql()) : 'NULL'))
				->where($db->quoteName('user_id') . ' = ' . $userId)
				->where($db->quoteName('year') . ' = ' . $year);
		} else {
			$columns = ['user_id', 'year', 'settled', 'settled_by', 'settled_at'];
			$values = [$userId, $year, (int) $settled, $settledBy, $settled ? Factory::getDate()->toSql() : null];
			$query = $db->getQuery(true)
				->insert($db->quoteName('#__arbeitsstunden_settlements'))
				->columns(array_map([$db, 'quoteName'], $columns))
				->values($userId . ',' . $year . ',' . (int) $settled . ',' . $settledBy . ',' . ($settled ? $db->quote(Factory::getDate()->toSql()) : 'NULL'));
		}

		$db->setQuery($query)->execute();
	}

	public function getEntry(int $id): ?object
	{
		if ($id < 1) {
			return null;
		}

		$db = Factory::getDbo();
		$user = Factory::getApplication()->getIdentity();
		$query = $db->getQuery(true)
			->select('a.*')
			->from($db->quoteName('#__arbeitsstunden_entries', 'a'))
			->where($db->quoteName('a.id') . ' = ' . $id);

		if (!$this->canManageEntries($user)) {
			$query->where($db->quoteName('a.user_id') . ' = ' . (int) $user->id);
		}

		$db->setQuery($query);

		return $db->loadObject() ?: null;
	}

	public function getUsers(): array
	{
		$db = Factory::getDbo();
		$query = $db->getQuery(true)
			->select([$db->quoteName('id'), $db->quoteName('name')])
			->from($db->quoteName('#__users'))
			->order($db->quoteName('name'));
		$db->setQuery($query);

		return $db->loadObjectList();
	}

	private function canViewAllTotals($user): bool
	{
		return $user->authorise('arbeitsstunden.viewall', 'com_arbeitsstunden')
			|| $this->canManageEntries($user)
			|| $user->authorise('arbeitsstunden.cashier', 'com_arbeitsstunden')
			|| $user->authorise('core.admin');
	}

	private function canManageEntries($user): bool
	{
		return $user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden');
	}
}
