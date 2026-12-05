<?php

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$editing = $this->entry !== null;
?>
<div class="com-arbeitsstunden">
	<h1><?php echo Text::_('COM_ARBEITSSTUNDEN'); ?></h1>
	<form action="<?php echo Route::_('index.php?option=com_arbeitsstunden', false); ?>" method="get" class="row g-2 align-items-end mb-3">
		<input type="hidden" name="option" value="com_arbeitsstunden">
		<div class="col-auto">
			<label class="form-label" for="arbeitsstunden_year"><?php echo Text::_('COM_ARBEITSSTUNDEN_SELECT_YEAR'); ?></label>
			<select class="form-select" name="year" id="arbeitsstunden_year" onchange="this.form.submit()">
				<?php foreach ($this->availableYears as $year) : ?>
					<option value="<?php echo (int) $year; ?>" <?php echo (int) $year === $this->selectedYear ? 'selected' : ''; ?>><?php echo (int) $year; ?></option>
				<?php endforeach; ?>
			</select>
		</div>
	</form>
	<?php if ($this->yearSettled && !$this->canManage && !$this->canCashier) : ?>
		<p class="small text-muted"><?php echo Text::_('COM_ARBEITSSTUNDEN_YEAR_SETTLED'); ?></p>
	<?php endif; ?>
	<?php if ($editing || $this->canCreate) : ?>
		<h2><?php echo $editing ? Text::_('COM_ARBEITSSTUNDEN_EDIT_ENTRY') : Text::_('COM_ARBEITSSTUNDEN_NEW_ENTRY'); ?></h2>
		<form action="<?php echo Route::_('index.php?option=com_arbeitsstunden&task=entry.save'); ?>" method="post" class="form-validate mb-4">
			<?php if ($this->canManage) : ?>
				<div class="mb-3">
					<label class="form-label" for="jform_user_id"><?php echo Text::_('COM_ARBEITSSTUNDEN_USER'); ?></label>
					<select class="form-select" name="jform[user_id]" id="jform_user_id" required>
						<option value=""><?php echo Text::_('COM_ARBEITSSTUNDEN_SELECT_USER'); ?></option>
						<?php foreach ($this->users as $user) : ?>
							<option value="<?php echo (int) $user->id; ?>" <?php echo $editing && (int) $this->entry->user_id === (int) $user->id ? 'selected' : ''; ?>>
								<?php echo htmlspecialchars($user->name, ENT_QUOTES, 'UTF-8'); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>
			<div class="mb-3">
				<label class="form-label" for="jform_entry_date"><?php echo Text::_('COM_ARBEITSSTUNDEN_DATE'); ?></label>
				<input class="form-control" type="date" name="jform[entry_date]" id="jform_entry_date" required value="<?php echo htmlspecialchars($this->entry->entry_date ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?>">
			</div>
			<div class="mb-3">
				<label class="form-label" for="jform_hours"><?php echo Text::_('COM_ARBEITSSTUNDEN_HOURS'); ?></label>
				<input class="form-control" type="number" min="0" max="24" step="0.25" name="jform[hours]" id="jform_hours" required value="<?php echo htmlspecialchars($this->entry->hours ?? '0.00', ENT_QUOTES, 'UTF-8'); ?>">
			</div>
			<div class="mb-3">
				<label class="form-label" for="jform_note"><?php echo Text::_('COM_ARBEITSSTUNDEN_NOTE'); ?></label>
				<textarea class="form-control" name="jform[note]" id="jform_note" rows="3"><?php echo htmlspecialchars($this->entry->note ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
			</div>
			<input type="hidden" name="jform[id]" value="<?php echo (int) ($this->entry->id ?? 0); ?>">
			<button class="btn btn-primary" type="submit"><?php echo Text::_('JSAVE'); ?></button>
			<?php if ($editing) : ?>
				<a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_arbeitsstunden', false); ?>"><?php echo Text::_('JCANCEL'); ?></a>
			<?php endif; ?>
			<?php echo HTMLHelper::_('form.token'); ?>
		</form>
	<?php endif; ?>

	<h2><?php echo Text::_('COM_ARBEITSSTUNDEN_ANNUAL_TOTALS'); ?></h2>
	<table class="table">
		<thead>
			<tr>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_YEAR'); ?></th>
				<?php if ($this->canViewAnnualTotals) : ?><th><?php echo Text::_('COM_ARBEITSSTUNDEN_USER'); ?></th><?php endif; ?>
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
				<?php if ($this->canViewAnnualTotals) : ?><td><?php echo htmlspecialchars($total->user_name ?: Text::_('COM_ARBEITSSTUNDEN_UNKNOWN_USER'), ENT_QUOTES, 'UTF-8'); ?></td><?php endif; ?>
				<td><?php echo number_format((float) $total->total_hours, 2, ',', '.'); ?></td>
				<td><?php echo (int) $total->exempt === 1 ? Text::_('COM_ARBEITSSTUNDEN_EXEMPT') : number_format((float) $total->required_hours, 2, ',', '.'); ?></td>
				<td><?php echo (int) $total->exempt === 1 ? '0,00' : number_format((float) $total->missing_hours, 2, ',', '.'); ?></td>
				<td><?php echo number_format((float) $total->cost, 2, ',', '.') . ' €'; ?></td>
				<td>
					<?php if ($this->canCashier) : ?>
						<form action="<?php echo Route::_('index.php?option=com_arbeitsstunden&task=entry.settle'); ?>" method="post" class="d-inline">
							<input type="hidden" name="user_id" value="<?php echo (int) $total->user_id; ?>">
							<input type="hidden" name="year" value="<?php echo (int) $total->year; ?>">
							<input type="hidden" name="settled" value="<?php echo (int) $total->settled === 1 ? '0' : '1'; ?>">
							<button class="btn btn-sm <?php echo (int) $total->settled === 1 ? 'btn-success' : 'btn-secondary'; ?>" type="submit">
								<?php echo (int) $total->settled === 1 ? Text::_('COM_ARBEITSSTUNDEN_SETTLED_YES') : Text::_('COM_ARBEITSSTUNDEN_SETTLED_NO'); ?>
							</button>
							<?php echo HTMLHelper::_('form.token'); ?>
						</form>
					<?php else : ?>
						<?php echo (int) $total->settled === 1 ? Text::_('COM_ARBEITSSTUNDEN_SETTLED_YES') : Text::_('COM_ARBEITSSTUNDEN_SETTLED_NO'); ?>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		<?php if (!$this->annualTotals) : ?>
			<tr><td colspan="<?php echo 6 + ($this->canViewAnnualTotals ? 1 : 0); ?>"><?php echo Text::_('COM_ARBEITSSTUNDEN_NO_DATA'); ?></td></tr>
		<?php endif; ?>
		</tbody>
	</table>

	<h2><?php echo Text::_('COM_ARBEITSSTUNDEN_ENTRIES'); ?></h2>
	<table class="table">
		<thead>
			<tr>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_DATE'); ?></th>
				<?php if ($this->canManage) : ?><th><?php echo Text::_('COM_ARBEITSSTUNDEN_USER'); ?></th><?php endif; ?>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_HOURS'); ?></th>
				<th><?php echo Text::_('COM_ARBEITSSTUNDEN_NOTE'); ?></th>
				<?php if ($this->canEdit || $this->canDelete) : ?><th><?php echo Text::_('COM_ARBEITSSTUNDEN_ACTIONS'); ?></th><?php endif; ?>
			</tr>
		</thead>
		<tbody>
		<?php foreach ($this->items as $item) : ?>
			<tr>
				<td><?php echo htmlspecialchars($item->entry_date, ENT_QUOTES, 'UTF-8'); ?></td>
				<?php if ($this->canManage) : ?><td><?php echo htmlspecialchars($item->user_name ?: Text::_('COM_ARBEITSSTUNDEN_UNKNOWN_USER'), ENT_QUOTES, 'UTF-8'); ?></td><?php endif; ?>
				<td><?php echo number_format((float) $item->hours, 2, ',', '.'); ?></td>
				<td><?php echo nl2br(htmlspecialchars($item->note, ENT_QUOTES, 'UTF-8')); ?></td>
				<?php if ($this->canEdit || $this->canDelete) : ?>
					<td>
						<?php if ($this->canEdit && ($this->canManage || (int) $item->user_id === (int) Factory::getApplication()->getIdentity()->id)) : ?>
							<a class="btn btn-sm btn-secondary" href="<?php echo Route::_('index.php?option=com_arbeitsstunden&view=arbeitsstunden&id=' . (int) $item->id); ?>"><?php echo Text::_('JACTION_EDIT'); ?></a>
						<?php endif; ?>
						<?php if ($this->canDelete && ($this->canManage || (int) $item->user_id === (int) Factory::getApplication()->getIdentity()->id)) : ?>
							<form action="<?php echo Route::_('index.php?option=com_arbeitsstunden&task=entry.delete'); ?>" method="post" class="d-inline">
								<input type="hidden" name="id" value="<?php echo (int) $item->id; ?>">
								<button class="btn btn-sm btn-danger" type="submit"><?php echo Text::_('JACTION_DELETE'); ?></button>
								<?php echo HTMLHelper::_('form.token'); ?>
							</form>
						<?php endif; ?>
					</td>
				<?php endif; ?>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php echo $this->pagination->getListFooter(); ?>
</div>
