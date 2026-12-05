<?php

namespace SMC\Component\Arbeitsstunden\Site\Helper;

defined('_JEXEC') or die;

final class MemberGroupHelper
  {
    private const GROUP_TITLE = 'Mitglieder';

public static function getGroupId($db): int
    {
      $query = $db->getQuery(true)
        ->select($db->quoteName('id'))
        ->from($db->quoteName('#__usergroups'))
        ->where($db->quoteName('title') . ' = ' . $db->quote(self::GROUP_TITLE));
      $db->setQuery($query);
      $groupIds = $db->loadColumn();

    if (count($groupIds) !== 1) {
      throw new \RuntimeException('Die Joomla-Benutzergruppe "Mitglieder" muss genau einmal vorhanden sein.');
    }

    return (int) $groupIds[0];
    }

public static function isMember($db, int $userId, ?int $groupId = null): bool
    {
      if ($userId < 1) {
        return false;
      }

    $groupId = $groupId ?? self::getGroupId($db);
      $query = $db->getQuery(true)
        ->select('1')
        ->from($db->quoteName('#__user_usergroup_map'))
        ->where($db->quoteName('user_id') . ' = ' . $userId)
        ->where($db->quoteName('group_id') . ' = ' . $groupId);
      $db->setQuery($query);

    return (bool) $db->loadResult();
    }
  }
