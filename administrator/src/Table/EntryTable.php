<?php

namespace SMC\Component\Arbeitsstunden\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use SMC\Component\Arbeitsstunden\Administrator\Helper\MemberGroupHelper;

class EntryTable extends Table
{
	public function __construct($db)
	{
		parent::__construct('#__arbeitsstunden_entries', 'id', $db);
	}

	public function check(): bool
	{
		$this->user_id = (int) $this->user_id;
		$this->entry_date = trim((string) $this->entry_date);
		$this->note = trim((string) $this->note);

		if ($this->user_id < 1 || !Factory::getUser($this->user_id)->id) {
			$this->setError('Bitte wählen Sie einen gültigen Joomla-Benutzer aus.');

			return false;
		}

		if (!MemberGroupHelper::isMember(Factory::getDbo(), $this->user_id)) {
			$this->setError('Bitte wählen Sie einen Benutzer aus der Joomla-Benutzergruppe "Mitglieder" aus.');

			return false;
		}

		$date = \DateTime::createFromFormat('!Y-m-d', $this->entry_date);

		if (!$date || $date->format('Y-m-d') !== $this->entry_date) {
			$this->setError('Bitte geben Sie ein gültiges Datum an.');

			return false;
		}

		if (!is_numeric($this->hours) || (float) $this->hours < 0 || (float) $this->hours > 24) {
			$this->setError('Arbeitsstunden müssen zwischen 0 und 24 liegen.');

			return false;
		}

		$this->hours = number_format((float) $this->hours, 2, '.', '');
		$this->modified = Factory::getDate()->toSql();

		if (empty($this->created)) {
			$this->created = $this->modified;
		}

		return true;
	}
}
