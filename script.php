<?php

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Table\Asset;

class Com_ArbeitsstundenInstallerScript
{
	public function install(InstallerAdapter $parent): bool
	{
		$this->clearParentGroupPermissions();

		return true;
	}

	public function update(InstallerAdapter $parent): bool
	{
		$this->clearParentGroupPermissions();

		return true;
	}

	public function uninstall(InstallerAdapter $parent): bool
	{
		return true;
	}

	private function clearParentGroupPermissions(): void
	{
		$db = Factory::getDbo();
		$query = $db->getQuery(true)
			->select($db->quoteName('id'))
			->from($db->quoteName('#__usergroups'))
			// Joomla's built-in Public and Registered groups have stable IDs; their titles can change.
			->where($db->quoteName('id') . ' IN (1, 2)');
		$db->setQuery($query);
		$parentGroupIds = array_map('strval', $db->loadColumn());

		if (!$parentGroupIds) {
			return;
		}

		$query = $db->getQuery(true)
			->select([$db->quoteName('id'), $db->quoteName('rules')])
			->from($db->quoteName('#__assets'))
			->where($db->quoteName('name') . ' = ' . $db->quote('com_arbeitsstunden'));
		$db->setQuery($query);
		$asset = $db->loadObject();

		if (!$asset) {
			return;
		}

		$rules = json_decode((string) $asset->rules, true);
		if (!is_array($rules)) {
			$rules = [];
		}

		$changed = false;
		foreach ($rules as &$groupRules) {
			if (!is_array($groupRules)) {
				continue;
			}

			foreach ($parentGroupIds as $groupId) {
				if (array_key_exists($groupId, $groupRules)) {
					unset($groupRules[$groupId]);
					$changed = true;
				}
			}
		}
		unset($groupRules);

		if (!$changed) {
			return;
		}

		$table = new Asset($db);
		if (!$table->load((int) $asset->id)) {
			throw new \RuntimeException('Die Berechtigungen der Arbeitsstunden-Komponente konnten nicht geladen werden.');
		}

		$table->rules = json_encode($rules);
		if (!$table->store()) {
			throw new \RuntimeException($table->getError() ?: 'Die geerbten Berechtigungen konnten nicht zurückgesetzt werden.');
		}
	}
}
