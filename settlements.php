<?php
require_once __DIR__ . "/session.php";
include "db.php";
include_once "functions.php";
$role = requireRole([ROLE_ADMIN, ROLE_SUPERVISOR, ROLE_FINANCE, ROLE_STAFF]);
settleEnsure($c);
$where = "AND " . custodyScope($c, $role);   // الموظف يتابع عُهده فقط
$res = $c->query("SELECT cu.custody_id, e.full_name, cu.amount, cu.remaining_amount, cu.status,
        (SELECT s.status FROM custody_settlement s WHERE s.custody_id = cu.custody_id ORDER BY s.settlement_id DESC LIMIT 1) AS st
        FROM " . SQL_CUSTODY_EMP . " WHERE cu.status IN ('مصروفة','مغلقة') $where ORDER BY cu.status, cu.custody_id DESC");
$pageTitle = 'تسوية العُهد';
include 'layout_top.php';
include 'merged_tabs.php';
?>
<div class="page-head"><h1>تسوية العُهد</h1><p>الموظف المالي يفتح العُهدة ويسويها.</p></div>
<section class="panel"><div class="table-wrap"><table class="data">
<thead><tr><th>العُهدة</th><th>الموظف</th><th>المبلغ</th><th>المتبقي</th><th>الحالة</th><th>التسوية</th><th></th></tr></thead><tbody>
<?php while ($r = $res->fetch_assoc()) { ?>
<tr><td>#<?php echo (int)$r['custody_id']; ?></td><td><?php echo h($r['full_name']); ?></td><td><?php echo money($r['amount']); ?></td><td><?php echo money($r['remaining_amount']); ?></td>
<td><?php echo h($r['status']); ?></td><td><?php echo h($r['status'] === 'مغلقة' ? 'تمت' : 'لم تتم'); ?></td>
<td><a class="btn btn-quiet btn-sm" href="settlement.php?id=<?php echo (int)$r['custody_id']; ?>">فتح</a></td></tr>
<?php } ?>
</tbody></table></div></section>
<?php include __DIR__ . '/layout_bottom.php'; ?>
