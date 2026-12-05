<?php

namespace SMC\Component\Arbeitsstunden\Site\View\Arbeitsstunden;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
	protected $items;
	protected $pagination;
	protected $annualTotals;
	protected $entry;
	protected $users;
	protected $canViewAnnualTotals;
	protected $canManage;
	protected $canCreate;
	protected $canEdit;
	protected $canDelete;
	protected $selectedYear;
	protected $availableYears;
	protected $canCashier;
	protected $yearSettled;

	public function display($tpl = null): void
	{
		$user = Factory::getApplication()->getIdentity();

		$canAccess = $user->authorise('core.view', 'com_arbeitsstunden')
			|| $user->authorise('arbeitsstunden.viewall', 'com_arbeitsstunden')
			|| $user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden')
			|| $user->authorise('arbeitsstunden.cashier', 'com_arbeitsstunden')
			|| $user->authorise('core.admin');

		if (!$user->id || !$canAccess) {
			throw new \RuntimeException('Sie haben keinen Zugriff auf die Arbeitsstunden.', 403);
		}

		$this->canViewAnnualTotals = $user->authorise('arbeitsstunden.viewall', 'com_arbeitsstunden')
			|| $user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden')
			|| $user->authorise('arbeitsstunden.cashier', 'com_arbeitsstunden')
			|| $user->authorise('core.admin');
		$this->canManage = $user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden');
		$this->canCreate = $this->canManage || $user->authorise('core.create', 'com_arbeitsstunden') || $user->authorise('core.admin');
		$this->canEdit = $this->canManage || $user->authorise('core.edit', 'com_arbeitsstunden');
		$this->canDelete = $this->canManage || $user->authorise('core.delete', 'com_arbeitsstunden');
		$this->canCashier = $user->authorise('core.admin')
			|| $user->authorise('arbeitsstunden.cashier', 'com_arbeitsstunden');
		$this->items = $this->get('Items');
		$this->pagination = $this->get('Pagination');
		$this->annualTotals = $this->getModel()->getAnnualTotals();
		$this->availableYears = $this->getModel()->getAvailableYears();
		$this->selectedYear = (int) $this->getModel()->getState('filter.year', (int) date('Y'));
		$this->yearSettled = $this->getModel()->isSettled((int) $user->id, $this->selectedYear);

		if (!$this->canManage && !$user->authorise('core.admin') && $this->yearSettled) {
			$this->canCreate = false;
		}
		$id = Factory::getApplication()->input->getInt('id');
		$this->entry = $id ? $this->getModel()->getEntry($id) : null;

		if ($id && !$this->entry) {
			throw new \RuntimeException('Der Stundeneintrag wurde nicht gefunden oder darf nicht angezeigt werden.', 404);
		}

		if ($id && !$this->canManage && (!$this->canEdit || (int) $this->entry->user_id !== (int) $user->id)) {
			throw new \RuntimeException('Sie dürfen diesen Eintrag nicht bearbeiten.', 403);
		}

		$this->users = $this->canManage ? $this->getModel()->getUsers() : [];

		parent::display($tpl);
	}
}
