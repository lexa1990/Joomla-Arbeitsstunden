<?php

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$item = $this->item;
?>
<form action="<?php echo Route::_('index.php?option=com_arbeitsstunden&task=entry.save'); ?>" method="post" class="form-validate">
	<div class="mb-3">
		<label class="form-label" for="jform_user_id"><?php echo Text::_('COM_ARBEITSSTUNDEN_USER'); ?></label>
		<select class="form-select" name="jform[user_id]" id="jform_user_id" required>
			<option value=""><?php echo Text::_('COM_ARBEITSSTUNDEN_SELECT_USER'); ?></option>
			<?php foreach ($this->users as $user) : ?>
				<option value="<?php echo (int) $user->id; ?>" <?php echo $item && (int) $item->user_id === (int) $user->id ? 'selected' : ''; ?>>
					<?php echo htmlspecialchars($user->name, ENT_QUOTES, 'UTF-8'); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</div>
	<div class="mb-3">
		<label class="form-label" for="jform_entry_date"><?php echo Text::_('COM_ARBEITSSTUNDEN_DATE'); ?></label>
		<input class="form-control" type="date" name="jform[entry_date]" id="jform_entry_date" required value="<?php echo htmlspecialchars($item->entry_date ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?>">
	</div>
	<div class="mb-3">
		<label class="form-label" for="jform_hours"><?php echo Text::_('COM_ARBEITSSTUNDEN_HOURS'); ?></label>
		<input class="form-control" type="number" min="0" max="24" step="0.25" name="jform[hours]" id="jform_hours" required value="<?php echo htmlspecialchars($item->hours ?? '0.00', ENT_QUOTES, 'UTF-8'); ?>">
	</div>
	<div class="mb-3">
		<label class="form-label" for="jform_note"><?php echo Text::_('COM_ARBEITSSTUNDEN_NOTE'); ?></label>
		<textarea class="form-control" name="jform[note]" id="jform_note" rows="4"><?php echo htmlspecialchars($item->note ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
	</div>
	<input type="hidden" name="jform[id]" value="<?php echo (int) ($item->id ?? 0); ?>">
	<button class="btn btn-primary" type="submit"><?php echo Text::_('JSAVE'); ?></button>
	<a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_arbeitsstunden&view=entries'); ?>"><?php echo Text::_('JCANCEL'); ?></a>
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
