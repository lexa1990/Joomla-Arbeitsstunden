<?php

namespace SMC\Component\Arbeitsstunden\Administrator\View\Entries;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
	protected $items;
	protected $pagination;
	protected $annualTotals;
	protected $selectedYear;
	protected $availableYears;
	protected $members;

	public function display($tpl = null): void
	{
		$user = Factory::getApplication()->getIdentity();

		if (!$user->authorise('core.manage', 'com_arbeitsstunden')) {
			throw new \RuntimeException('Keine Berechtigung für die Stundenverwaltung.', 403);
		}

		if (!$user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden')) {
			throw new \RuntimeException('Keine Berechtigung zum Verwalten der Einträge.', 403);
		}

		$this->items = $this->get('Items');
		$this->pagination = $this->get('Pagination');
		$this->annualTotals = $this->getModel()->getAnnualTotals();
		$this->selectedYear = (int) $this->getModel()->getState('filter.year', (int) date('Y'));
		$this->availableYears = $this->getModel()->getAvailableYears();
		$this->members = $this->getModel()->getUsersWithExemptions();

		parent::display($tpl);
	}
}
