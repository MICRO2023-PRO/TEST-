<?php
function sidebar($admin,$page,$user): void {
    $prefix=$admin?'admin/':'customer/';
    $items=$admin?['dashboard'=>['layout-dashboard','Overview'],'reservations'=>['calendar-check','Reservations'],'rooms'=>['bed-double','Rooms'],'calendar'=>['calendar-days','Calendar'],'guests'=>['users','Guests'],'payments'=>['wallet','Payments'],'reports'=>['chart-column','Reports'],'settings'=>['settings','Settings']]:
        ['dashboard'=>['layout-dashboard','Dashboard'],'reservations'=>['calendar-check','My Reservations'],'profile'=>['user-round','Profile'],'notifications'=>['bell','Notifications'],'payments'=>['wallet','Payment History'],'settings'=>['settings','Settings']];
    if($user['role']==='staff') $items['settings']=['settings','My Account'];
    ?>
    <aside class="side"><button class="plain" data-menu="side-links" aria-expanded="false"><?=icon('menu')?> <?=$admin?'Hotel Operations':'My Account'?></button>
    <div id="side-links"><?php foreach($items as $dest=>[$symbol,$label]):?><a href="?p=<?=$prefix.$dest?>" class="<?=$page===$prefix.$dest?'active':''?>"><?=icon($symbol)?><?=$label?>
    <?php if($dest==='notifications' && ($count=val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL',[$user['id']]))):?><b><?=$count?></b><?php endif;?></a><?php endforeach;?>
    <form method="post" action="?p=auth/logout"><?=csrf()?><button class="plain"><?=icon('log-out')?>Sign Out</button></form></div></aside>
<?php }
function metrics(array $data): void {
    echo '<div class="metrics">';
    foreach($data as $label=>[$value,$icon]) echo '<div class="panel">'.icon($icon).'<div><small>'.e($label).'</small><b>'.e($value).'</b></div></div>';
    echo '</div>';
}
function historyTable($records,$admin=false,$payment=false): void {
    if(!$records){echo emptyState('No records found.');return;} ?>
    <div class="table"><table><thead><tr><th>Reference</th><th>Guest / Room</th><th><?=$payment?'Payment method':'Stay'?></th><th>Amount</th><th>Payment</th><th><?=$payment?'Paid on':'Reservation'?></th><th>Details</th></tr></thead><tbody>
    <?php foreach($records as $r):?><tr><td><a href="?p=<?=$admin?'admin':'customer'?>/reservations&id=<?=$r['id']?>"><?=e($r['reference'])?></a></td><td><?=e($r['guest_name'])?><br><small><?=e($r['numbers'])?></small></td>
    <td><?=$payment?e($r['method']):nice($r['arrival']).'<br>'.nice($r['departure'])?></td><td><?=money($r['total'])?></td><td><?=badge(paymentLabel($r))?></td>
    <td><?=$payment?($r['paid_at']?nice($r['paid_at']):'—'):badge($r['status'])?></td><td><a href="?p=<?=$admin?'admin':'customer'?>/<?=$payment && $admin?'payments':'reservations'?>&id=<?=$r['id']?>">View</a>
    <?php if($r['invoice_id']):?> · <a href="?p=confirmation&id=<?=$r['id']?>&invoice=1">Invoice</a><?php endif;?></td></tr><?php endforeach;?></tbody></table></div>
<?php }
function passwordForm($user): void {
    if(isset($_POST['changePassword'])){
        ensure(is_string($_POST['current']??null) && password_verify($_POST['current'],val('SELECT password_hash FROM users WHERE id=?',[$user['id']])),'Current password is incorrect.');
        $hash=newHash($_POST['password']??'',$_POST['confirm']??'');
        transaction(function() use($hash,$user){
            run('UPDATE users SET password_hash=?,version=version+1 WHERE id=?',[$hash,$user['id']]);
            run('DELETE FROM password_resets WHERE user_id=?',[$user['id']]);
            audit('password.changed',(string)$user['id']);
        });
        signOut();
    } ?>
    <form class="panel pad stack" method="post"><?=csrf()?><h3>Change Password</h3><label>Current password<input name="current" type="password" required></label><label>New password<input name="password" type="password" minlength="12" maxlength="72" required></label><label>Confirm password<input name="confirm" type="password" required></label><button name="changePassword">Save and Sign Out</button></form>
<?php }
function activity($uid,$limit=100): void {
    $messages=rows('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT '.(int)$limit,[$uid]);
    if(!$messages) echo emptyState('No notifications yet.');
    foreach($messages as $m) echo '<div class="spread line"><span>'.icon($m['read_at']?'mail-open':'bell').' '.e($m['body']).'</span><small>'.nice($m['created_at'],'M j, Y · g:i A').'</small></div>';
}
