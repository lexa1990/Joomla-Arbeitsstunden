<?php

namespace SMC\Component\Arbeitsstunden\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use SMC\Component\Arbeitsstunden\Administrator\Helper\MemberGroupHelper;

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
			->join('INNER', $db->quoteName('#__user_usergroup_map', 'member_map')
				. ' ON ' . $db->quoteName('member_map.user_id') . ' = ' . $db->quoteName('a.user_id')
				. ' AND ' . $db->quoteName('member_map.group_id') . ' = ' . MemberGroupHelper::getGroupId($db))
			->where($db->quoteName('a.id') . ' = ' . $id);
		$db->setQuery($query);

		return $db->loadObject() ?: null;
	}

	public function getUsers(): array
	{
		$db = Factory::getDbo();
		$groupId = MemberGroupHelper::getGroupId($db);
		$query = $db->getQuery(true)
			->select([$db->quoteName('u.id'), $db->quoteName('u.name')])
			->from($db->quoteName('#__users', 'u'))
			->join('INNER', $db->quoteName('#__user_usergroup_map', 'member_map')
				. ' ON ' . $db->quoteName('member_map.user_id') . ' = ' . $db->quoteName('u.id')
				. ' AND ' . $db->quoteName('member_map.group_id') . ' = ' . $groupId)
			->order($db->quoteName('u.name'));
		$db->setQuery($query);

		return $db->loadObjectList();
	}
}
