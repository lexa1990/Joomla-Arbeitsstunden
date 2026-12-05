<?php

namespace SMC\Component\Arbeitsstunden\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use SMC\Component\Arbeitsstunden\Administrator\Helper\MemberGroupHelper;
use SMC\Component\Arbeitsstunden\Administrator\Table\EntryTable;

class EntryController extends BaseController
{
	public function saveExemptions(): void
	{
		if (!Session::checkToken()) {
			throw new \RuntimeException('Ungültiges Sicherheitstoken.', 403);
		}

		$user = $this->app->getIdentity();
		if (!$user->authorise('core.manage', 'com_arbeitsstunden') || !$user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden')) {
			throw new \RuntimeException('Keine Berechtigung zur Verwaltung der Befreiungen.', 403);
		}

		$exemptIds = $this->input->post->get('exempt', [], 'array');
		$this->getModel('Entries')->setExemptions(array_map('intval', $exemptIds));
		$year = $this->input->post->getInt('year');
		$this->setRedirect(Route::_('index.php?option=com_arbeitsstunden&view=entries&year=' . $year, false), 'Befreiungen gespeichert.');
	}

	public function save(): void
	{
		if (!Session::checkToken()) {
			throw new \RuntimeException('Ungültiges Sicherheitstoken.', 403);
		}

		$user = $this->app->getIdentity();

		if (!$user->authorise('core.manage', 'com_arbeitsstunden')) {
			throw new \RuntimeException('Keine Berechtigung für die Stundenverwaltung.', 403);
		}

		if (!$user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden')) {
			throw new \RuntimeException('Keine Berechtigung zum Verwalten der Einträge.', 403);
		}

		$data = $this->input->post->get('jform', [], 'array');
		$id = (int) ($data['id'] ?? 0);
		$table = new EntryTable(Factory::getDbo());

		if ($id && !$table->load($id)) {
			throw new \RuntimeException('Der Stundeneintrag wurde nicht gefunden.', 404);
		}

		$table->user_id = (int) ($data['user_id'] ?? 0);
		$table->entry_date = trim((string) ($data['entry_date'] ?? ''));
		$table->hours = $data['hours'] ?? '';
		$table->note = trim((string) ($data['note'] ?? ''));
		$table->created_by = $id ? (int) $table->created_by : (int) $user->id;

		if (!$table->check()) {
			throw new \RuntimeException($table->getError() ?: 'Der Stundeneintrag konnte nicht gespeichert werden.');
		}

		if (!$id && !$user->authorise('core.admin') && $this->getModel('Entries')->isSettled((int) $table->user_id, (int) substr((string) $table->entry_date, 0, 4))) {
			$this->app->enqueueMessage(\Joomla\CMS\Language\Text::_('COM_ARBEITSSTUNDEN_YEAR_SETTLED'), 'warning');
			$this->setRedirect(Route::_('index.php?option=com_arbeitsstunden&view=entries&year=' . (int) substr((string) $table->entry_date, 0, 4), false));

			return;
		}

		if (!$table->store()) {
			throw new \RuntimeException($table->getError() ?: 'Der Stundeneintrag konnte nicht gespeichert werden.');
		}

		$this->setRedirect(Route::_('index.php?option=com_arbeitsstunden&view=entries', false), 'Eintrag gespeichert.');
	}

	public function delete(): void
	{
		if (!Session::checkToken()) {
			throw new \RuntimeException('Ungültiges Sicherheitstoken.', 403);
		}

		$user = $this->app->getIdentity();

		if (!$user->authorise('core.manage', 'com_arbeitsstunden') || !$user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden')) {
			throw new \RuntimeException('Keine Berechtigung zum Löschen der Einträge.', 403);
		}

		$id = $this->input->post->getInt('id');
		$table = new EntryTable(Factory::getDbo());

		if (!$id || !$table->load($id)) {
			throw new \RuntimeException('Der Stundeneintrag wurde nicht gefunden.', 404);
		}

		if (!MemberGroupHelper::isMember(Factory::getDbo(), (int) $table->user_id)) {
			throw new \RuntimeException('Der Stundeneintrag wurde nicht gefunden.', 404);
		}

		if (!$table->delete($id)) {
			throw new \RuntimeException($table->getError() ?: 'Der Stundeneintrag konnte nicht gelöscht werden.');
		}

		$this->setRedirect(Route::_('index.php?option=com_arbeitsstunden&view=entries', false), 'Eintrag gelöscht.');
	}
}
