<?php

namespace SMC\Component\Arbeitsstunden\Site\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use SMC\Component\Arbeitsstunden\Site\Helper\MemberGroupHelper;
class EntryController extends BaseController
{
	public function save(): void
	{
		if (!Session::checkToken()) {
			throw new \RuntimeException('Ungültiges Sicherheitstoken.', 403);
		}

		$app = Factory::getApplication();
		$user = $app->getIdentity();

		$canManage = $user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden');
		$data = $this->input->post->get('jform', [], 'array');
		$id = (int) ($data['id'] ?? 0);
		$isAdministrator = $user->authorise('core.admin');

		if (!$user->id || (!$canManage && !$isAdministrator && !$user->authorise($id ? 'core.edit' : 'core.create', 'com_arbeitsstunden'))) {
			throw new \RuntimeException('Keine Berechtigung zum Speichern des Eintrags.', 403);
		}

		$db = Factory::getDbo();
		$table = $db->quoteName('#__arbeitsstunden_entries');
		$existing = null;

		if ($id) {
			$query = $db->getQuery(true)
				->select('*')
				->from($table)
				->where($db->quoteName('id') . ' = ' . $id);
			$db->setQuery($query);
			$existing = $db->loadObject();

			if (!$existing) {
				throw new \RuntimeException('Der Stundeneintrag wurde nicht gefunden.', 404);
			}

			if (!$canManage && (int) $existing->user_id !== (int) $user->id) {
				throw new \RuntimeException('Sie dürfen nur eigene Einträge bearbeiten.', 403);
			}
		}

		$userId = $canManage ? (int) ($data['user_id'] ?? 0) : (int) $user->id;
		$entryDate = trim((string) ($data['entry_date'] ?? ''));
		$date = \DateTime::createFromFormat('!Y-m-d', $entryDate);
		$hours = $data['hours'] ?? '';

		if (!$userId || !MemberGroupHelper::isMember($db, $userId)) {
			throw new \RuntimeException('Bitte wählen Sie einen Benutzer aus der Joomla-Benutzergruppe "Mitglieder" aus.');
		}

		if (!$date || $date->format('Y-m-d') !== $entryDate) {
			throw new \RuntimeException('Bitte geben Sie ein gültiges Datum an.');
		}

		if (!$id && !$isAdministrator && $this->getModel('Arbeitsstunden')->isSettled($userId, (int) $date->format('Y'))) {
			$app->enqueueMessage(\Joomla\CMS\Language\Text::_('COM_ARBEITSSTUNDEN_YEAR_SETTLED'), 'warning');
			$this->setRedirect(Route::_('index.php?option=com_arbeitsstunden&year=' . (int) $date->format('Y'), false));

			return;
		}

		if (!is_numeric($hours) || (float) $hours < 0 || (float) $hours > 24) {
			throw new \RuntimeException('Arbeitsstunden müssen zwischen 0 und 24 liegen.');
		}

		$now = Factory::getDate()->toSql();
		$values = [
			'user_id' => $userId,
			'entry_date' => $entryDate,
			'hours' => number_format((float) $hours, 2, '.', ''),
			'note' => trim((string) ($data['note'] ?? '')),
			'modified' => $now,
		];

		if ($id) {
			$query = $db->getQuery(true)->update($table);

			foreach ($values as $column => $value) {
				$query->set($db->quoteName($column) . ' = ' . $db->quote($value));
			}

			$query->where($db->quoteName('id') . ' = ' . $id);
		} else {
			$values['created'] = $now;
			$values['created_by'] = (int) $user->id;
			$query = $db->getQuery(true)
				->insert($table)
				->columns(array_map([$db, 'quoteName'], array_keys($values)))
				->values(implode(',', array_map([$db, 'quote'], array_values($values))));
		}

		$db->setQuery($query)->execute();
		$app->enqueueMessage('Eintrag gespeichert.');
		$this->setRedirect(Route::_('index.php?option=com_arbeitsstunden', false));
	}

	public function settle(): void
	{
		if (!Session::checkToken()) {
			throw new \RuntimeException('Ungültiges Sicherheitstoken.', 403);
		}

		$app = Factory::getApplication();
		$user = $app->getIdentity();
		$canSettle = $user->authorise('core.admin')
			|| $user->authorise('arbeitsstunden.cashier', 'com_arbeitsstunden');

		if (!$user->id || !$canSettle) {
			throw new \RuntimeException('Keine Berechtigung zur Abrechnung.', 403);
		}

		$userId = $this->input->post->getInt('user_id');
		$year = $this->input->post->getInt('year');
		$settled = (bool) $this->input->post->getInt('settled');

		if ($userId < 1 || $year < 2000 || $year > 2100) {
			throw new \RuntimeException('Ungültige Abrechnungsangaben.');
		}

		$this->getModel('Arbeitsstunden')->setSettlement($userId, $year, $settled, (int) $user->id);
		$app->enqueueMessage($settled ? 'Mitglied als abgerechnet markiert.' : 'Abrechnung wurde zurückgenommen.');
		$this->setRedirect(Route::_('index.php?option=com_arbeitsstunden&year=' . $year, false));
	}

	public function delete(): void
	{
		if (!Session::checkToken()) {
			throw new \RuntimeException('Ungültiges Sicherheitstoken.', 403);
		}

		$user = Factory::getApplication()->getIdentity();
		$id = $this->input->post->getInt('id');
		$canView = $user->authorise('core.view', 'com_arbeitsstunden')
			|| $user->authorise('arbeitsstunden.viewall', 'com_arbeitsstunden')
			|| $user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden')
			|| $user->authorise('arbeitsstunden.cashier', 'com_arbeitsstunden');

		if (!$user->id || !$canView || (!$user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden') && !$user->authorise('core.delete', 'com_arbeitsstunden'))) {
			throw new \RuntimeException('Keine Berechtigung zum Löschen des Eintrags.', 403);
		}

		$db = Factory::getDbo();
		$query = $db->getQuery(true)
			->select($db->quoteName('user_id'))
			->from($db->quoteName('#__arbeitsstunden_entries'))
			->where($db->quoteName('id') . ' = ' . $id);
		$db->setQuery($query);
		$ownerId = $db->loadResult();

				if ($ownerId && !MemberGroupHelper::isMember($db, (int) $ownerId)) {
								throw new \RuntimeException('Der Stundeneintrag wurde nicht gefunden.', 404);
				}
		
		if (!$ownerId) {
			throw new \RuntimeException('Der Stundeneintrag wurde nicht gefunden.', 404);
		}

		if (!$user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden') && (int) $ownerId !== (int) $user->id) {
			throw new \RuntimeException('Sie dürfen nur eigene Einträge löschen.', 403);
		}

		$query = $db->getQuery(true)
			->delete($db->quoteName('#__arbeitsstunden_entries'))
			->where($db->quoteName('id') . ' = ' . $id);
		$db->setQuery($query)->execute();
		Factory::getApplication()->enqueueMessage('Eintrag gelöscht.');
		$this->setRedirect(Route::_('index.php?option=com_arbeitsstunden', false));
	}

	private function userExists($db, int $userId): bool
	{
		$query = $db->getQuery(true)
			->select('1')
			->from($db->quoteName('#__users'))
			->where($db->quoteName('id') . ' = ' . $userId);
		$db->setQuery($query);

		return (bool) $db->loadResult();
	}
}
