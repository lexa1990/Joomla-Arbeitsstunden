<?php

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.multiselect');
?>
<div>
	<div class="mb-3">
		<a class="btn btn-primary" href="<?php echo Route::_('index.php?option=com_arbeitsstunden&view=entry'); ?>">
			<?php echo Text::_('COM_ARBEITSSTUNDEN_NEW_ENTRY'); ?>
		</a>
	</div>
	<form action="<?php echo Route::_('index.php?option=com_arbeitsstunden&view=entries', false); ?>" method="get" class="row g-2 align-items-end mb-3">
		<input type="hidden" name="option" value="com_arbeitsstunden">
		<input type="hidden" name="view" value="entries">
		<div class="col-auto">
			<label class="form-label" for="arbeitsstunden_year"><?php echo Text::_('COM_ARBEITSSTUNDEN_SELECT_YEAR'); ?></label>
			<select class="form-select" name="year" id="arbeitsstunden_year" onchange="this.form.submit()">
				<?php foreach ($this->availableYears as $year) : ?>
					<option value="<?php echo (int) $year; ?>" <?php echo (int) $year === $this->selectedYear ? 'selected' : ''; ?>><?php echo (int) $year; ?></option>
				<?php endforeach; ?>
			</select>
		</div>
	</form>
	<h2><?php echo Text::_('COM_ARBEITSSTUNDEN_EXEMPT_MEMBERS'); ?></h2>
	<p class="small text-muted"><?php echo Text::_('COM_ARBEITSSTUNDEN_AGE_EXEMPTION_NOTE'); ?></p>
	<form action="<?php echo Route::_('index.php?option=com_arbeitsstunden&task=entry.saveExemptions'); ?>" method="post" class="mb-4">
		<input type="hidden" name="year" value="<?php echo (int) $this->selectedYear; ?>">
		<div class="row">
			<?php foreach ($this->members as $member) : ?>
				<div class="col-md-4 mb-2">
					<label class="form-check">
						<input class="form-check-input" type="checkbox" name="exempt[]" value="<?php echo (int) $member->id; ?>" <?php echo (int) $member->exempt === 1 ? 'checked' : ''; ?>>
						<span class="form-check-label"><?php echo htmlspecialchars($member->name, ENT_QUOTES, 'UTF-8'); ?></span>
						<?php if ($member->age_exempt) : ?>
							<small class="d-block text-muted"><?php echo Text::sprintf('COM_ARBEITSSTUNDEN_AGE_EXEMPT', (int) $member->age); ?></small>
						<?php endif; ?>
					</label>
				</div>
			<?php endforeach; ?>
		</div>
		<button class="btn btn-primary" type="submit"><?php echo Text::_('JSAVE'); ?></button>
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
	<h2><?php echo Text::_('COM_ARBEITSSTUNDEN_ANNUAL_TOTALS'); ?></h2>
	<table class="table">
		<thead>
			<tr>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_YEAR'); ?></th>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_USER'); ?></th>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_TOTAL_HOURS'); ?></th>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_REQUIRED_HOURS'); ?></th>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_MISSING_HOURS'); ?></th>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_COST'); ?></th>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_SETTLED'); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ($this->annualTotals as $total) : ?>
			<tr>
				<td><?php echo (int) $total->year; ?></td>
				<td><?php echo htmlspecialchars($total->user_name ?: Text::_('COM_ARBEITSSTUNDEN_UNKNOWN_USER'), ENT_QUOTES, 'UTF-8'); ?></td>
				<td><?php echo number_format((float) $total->total_hours, 2, ',', '.'); ?></td>
				<td><?php echo (int) $total->exempt === 1 ? Text::_('COM_ARBEITSSTUNDEN_EXEMPT') : number_format((float) $total->required_hours, 2, ',', '.'); ?></td>
				<td><?php echo (int) $total->exempt === 1 ? '0,00' : number_format((float) $total->missing_hours, 2, ',', '.'); ?></td>
				<td><?php echo number_format((float) $total->cost, 2, ',', '.') . ' €'; ?></td>
				<td><?php echo (int) $total->settled === 1 ? Text::_('COM_ARBEITSSTUNDEN_SETTLED_YES') : Text::_('COM_ARBEITSSTUNDEN_SETTLED_NO'); ?></td>
			</tr>
		<?php endforeach; ?>
		<?php if (!$this->annualTotals) : ?>
			<tr><td colspan="7"><?php echo Text::_('COM_ARBEITSSTUNDEN_NO_DATA'); ?></td></tr>
		<?php endif; ?>
		</tbody>
	</table>
	<table class="table">
		<thead>
			<tr>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_DATE'); ?></th>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_USER'); ?></th>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_HOURS'); ?></th>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_NOTE'); ?></th>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_ACTIONS'); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ($this->items as $item) : ?>
			<tr>
				<td><?php echo htmlspecialchars($item->entry_date, ENT_QUOTES, 'UTF-8'); ?></td>
				<td><?php echo htmlspecialchars($item->user_name ?: Text::_('COM_ARBEITSSTUNDEN_UNKNOWN_USER'), ENT_QUOTES, 'UTF-8'); ?></td>
				<td><?php echo number_format((float) $item->hours, 2, ',', '.'); ?></td>
				<td><?php echo nl2br(htmlspecialchars($item->note, ENT_QUOTES, 'UTF-8')); ?></td>
				<td>
					<a class="btn btn-sm btn-secondary" href="<?php echo Route::_('index.php?option=com_arbeitsstunden&view=entry&id=' . (int) $item->id); ?>">
						<?php echo Text::_('JACTION_EDIT'); ?>
					</a>
					<form action="<?php echo Route::_('index.php?option=com_arbeitsstunden&task=entry.delete'); ?>" method="post" class="d-inline">
						<input type="hidden" name="id" value="<?php echo (int) $item->id; ?>">
						<button class="btn btn-sm btn-danger" type="submit"><?php echo Text::_('JACTION_DELETE'); ?></button>
						<?php echo HTMLHelper::_('form.token'); ?>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php echo $this->pagination->getListFooter(); ?>
</div>
