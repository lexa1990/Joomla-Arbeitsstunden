<?php

namespace SMC\Component\Arbeitsstunden\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

class EntryModel extends BaseDatabaseModel
{
	public function getItem(int $id): ?object
	{
		if ($id < 1) {
			return null;
		}

		$db = Factory::getDbo();
		$query = $db->getQuery(true)
			->select('a.*')
			->from($db->quoteName('#__arbeitsstunden_entries', 'a'))
			->where($db->quoteName('a.id') . ' = ' . $id);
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
}
