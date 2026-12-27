<?php
// تسوية العُهدة: الموظف المالي وحده ينفذها فتُغلق العُهدة (البقية عرض فقط)
require_once __DIR__ . "/session.php";
include "db.php";
include_once "functions.php";

$role = requireRole([ROLE_ADMIN, ROLE_SUPERVISOR, ROLE_FINANCE, ROLE_STAFF]);
$id = (int)($_GET['id'] ?? $_POST['custody_id'] ?? 0);
settleEnsure($c);

$load = function () use ($c, $id) {
    return $c->query("SELECT cu.*, e.full_name FROM custody cu " . SQL_JOIN_EMP . " WHERE cu.custody_id = $id")->fetch_assoc();
};
$cu = $load();
if (!$cu) { die("العُهدة غير موجودة."); }
$isOwner = $role == ROLE_STAFF ? canSeeCustody($c, $role, $id) : ((int)$cu['employee_id'] === (int)myEmployeeId($c));
if (!($isOwner || roleInList($role, [ROLE_ADMIN, ROLE_SUPERVISOR, ROLE_FINANCE]))) { die("ليس لديك صلاحية."); }

$msg = ""; $err = "";
$ownerUser = userIdOfEmployee($c, $cu['employee_id']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'confirm' && $role == ROLE_FINANCE) {
            $res = settleByFinance($c, $id);
            if ($res[0]) {
                $msg = $res[1];
                logAct($c, "اعتماد تسوية العُهدة رقم $id");
                if ($ownerUser) { notifyUsers($c, [$ownerUser], "تمت تسوية عُهدتك رقم $id وإغلاقها.", "settlement.php?id=$id"); }
            } else { $err = $res[1]; }
        }
    } catch (Throwable $e) { $err = opFailedMsg($e); }
    $cu = $load();
}

$st = $c->query("SELECT * FROM custody_settlement WHERE custody_id = $id ORDER BY settlement_id DESC LIMIT 1")->fetch_assoc();
$spent = (float)dbScalar($c, "SELECT COALESCE(SUM(amount),0) FROM expense WHERE custody_id = ? AND status <> 'مرفوض'", "i", $id);
$added = (float)dbScalar($c, "SELECT COALESCE(SUM(amount),0) FROM custody_replenishment WHERE custody_id = ? AND status = 'مصروفة'", "i", $id);
$pend  = (int)dbScalar($c, "SELECT COUNT(*) FROM expense WHERE custody_id = ? AND status = 'قيد المراجعة'", "i", $id);
$pending = $st && $st['status'] === 'قيد المراجعة';

$pageTitle = 'تسوية العُهدة رقم ' . $id;
include 'layout_top.php';
?>
    <div class="page-head head-row">
        <div>
            <h1>تسوية العُهدة رقم <?php echo $id; ?></h1>
            <p><?php echo h($cu['full_name']); ?> · <?php echo h($cu['reason']); ?></p>
        </div>
        <?php $rc = (int)dbScalar($c, "SELECT COALESCE(MAX(txn_id),0) FROM treasury_txn WHERE custody_id = ? AND kind = 'استرجاع عهدة'", "i", $id);
            if ($rc && roleInList($role, [ROLE_ADMIN, ROLE_FINANCE])) { ?><a class="btn" href="receipts.php?id=<?php echo $rc; ?>">سند القبض</a><?php } ?>
        <a class="btn btn-quiet" href="custody_view.php?id=<?php echo $id; ?>">رجوع للعُهدة</a>
    </div>
    <?php flashErr($err); ?>
    <?php flashOk($msg); ?>

    <section class="panel">
        <h2>كشف التسوية</h2>
        <dl class="kv">
            <div><dt>المبلغ الأول</dt><dd><?php echo money($cu['amount'] - $added); ?></dd></div>
            <div><dt>الاستعاضات</dt><dd><?php echo money($added); ?></dd></div>
            <div><dt>إجمالي العُهدة</dt><dd><?php echo money($cu['amount']); ?></dd></div>
            <div><dt>المصروف</dt><dd><?php echo money($spent); ?></dd></div>
            <div><dt><?php echo $cu['status'] === 'مغلقة' ? 'المبلغ المُرجَع للخزينة' : 'المتبقي للإرجاع'; ?></dt><dd class="big"><?php echo money($cu['remaining_amount']); ?> <small>د.ل</small></dd></div>
            <?php if ($st && $st['receipt_no']) { ?><div><dt>رقم سند القبض</dt><dd dir="ltr"><?php echo h($st['receipt_no']); ?></dd></div><?php } ?>
        </dl>
        <?php if ($pend > 0) { ?><p class="hint">يوجد <?php echo $pend; ?> مصروف قيد المراجعة، ولا تُعتمد التسوية قبل مراجعته.</p><?php } ?>

        <?php if ($cu['status'] === 'مصروفة' && $role == ROLE_FINANCE) { ?>
        <form method="post" action="settlement.php?id=<?php echo $id; ?>" onsubmit="return confirm('استلمت المتبقي وتريد تسوية العُهدة وإغلاقها؟');">
            <input type="hidden" name="action" value="confirm">
            <input type="hidden" name="custody_id" value="<?php echo $id; ?>">
            <button type="submit" class="btn" <?php echo $pend > 0 ? 'disabled' : ''; ?>>تسوية العُهدة</button>
        </form>
        <?php } elseif ($cu['status'] === 'مصروفة') { ?>
        <p class="hint">تسوية العُهدة يقوم بها الموظف المالي.</p>
        <?php } ?>
    </section>
<?php include __DIR__ . '/layout_bottom.php'; ?>
