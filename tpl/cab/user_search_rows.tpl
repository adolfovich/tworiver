<?php $escape = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }; ?>
<?php foreach ($result['rows'] as $row): ?>
<tr>
  <td><?= $escape($row['uchastok']) ?></td>
  <td><?= $escape($row['cad_number']) ?></td>
  <td><?= $escape(round((float)$row['p_area'], 2)) ?></td>
  <td class="text-wrap"><a href="/cab/admin_user?id=<?= (int)$row['id'] ?>"><?= $escape($row['name']) ?></a></td>
  <td><?= $row['phone'] ? '+'.$escape($row['phone']) : '' ?></td>
  <td><?php foreach ($row['contracts'] as $contract): ?><p><a href="/cab/admin_edit_contract?id=<?= (int)$contract['id'] ?>">№<?= $escape($contract['num'] ?: 'Б/Н') ?> от <?= $contract['date_start'] && $contract['date_start'] !== '0000-00-00' ? $escape(date('d.m.Y', strtotime($contract['date_start']))) : '---' ?></a></p><?php endforeach; ?></td>
  <td><?php foreach ($row['counters'] as $counter): ?><p><?= $escape($counter['model']) ?> №<?= $escape($counter['num']) ?></p><?php endforeach; ?></td>
  <td><?php foreach ($row['counters'] as $counter): ?><p><?= $escape($counter['modem_num']) ?></p><?php endforeach; ?></td>
  <td><?= $escape($row['balance']) ?></td><td></td>
  <td><form method="post" action="/cab/admin_users"><input type="hidden" name="_csrf" value="<?= $escape(snt_csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button type="submit" class="text-danger btn btn-link" aria-label="Заблокировать пользователя"><i class="fa fa-ban" aria-hidden="true"></i></button></form></td>
</tr>
<?php endforeach; ?>
