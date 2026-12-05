<?php

namespace SMC\Component\Arbeitsstunden\Administrator\View\Entry;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
	protected $item;
	protected $users;

	public function display($tpl = null): void
	{
		$user = Factory::getApplication()->getIdentity();

		if (!$user->authorise('core.manage', 'com_arbeitsstunden') || !$user->authorise('arbeitsstunden.manageentries', 'com_arbeitsstunden')) {
			throw new \RuntimeException('Keine Berechtigung zum Verwalten der Einträge.', 403);
		}

		$id = Factory::getApplication()->input->getInt('id');
		$model = $this->getModel();
		$this->item = $id ? $model->getItem($id) : null;

		if ($id && !$this->item) {
			throw new \RuntimeException('Der Stundeneintrag wurde nicht gefunden.', 404);
		}

		$this->users = $model->getUsers();

		parent::display($tpl);
	}
}
