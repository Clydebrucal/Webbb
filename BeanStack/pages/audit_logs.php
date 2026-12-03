<?php
$auditPageValue = $_GET['audit_page'] ?? '1';
$auditPage = is_string($auditPageValue) && ctype_digit($auditPageValue) ? max(1, (int)$auditPageValue) : 1;
$auditPageSize = 30;
$auditActionTypes = $pdo->query('SELECT DISTINCT action FROM audit_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
$auditFilters = beanstack_audit_log_filter_state($_GET, $auditActionTypes);
$auditStartDate = $auditFilters['start_date'];
$auditEndDate = $auditFilters['end_date'];
$auditAction = $auditFilters['action'];
$auditSearch = $auditFilters['search'];
$auditWhere = $auditFilters['where'];
$auditParams = $auditFilters['params'];
$auditRangeError = $auditFilters['error'];
$auditFrom = ' FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id';
$auditLogs = [];
$auditTotal = 0;
$auditTotalPages = 1;
if ($auditRangeError === '') {
    $auditFilterSql = $auditWhere ? ' WHERE ' . implode(' AND ', $auditWhere) : '';
    $auditCountStmt = $pdo->prepare('SELECT COUNT(*)' . $auditFrom . $auditFilterSql);
    $auditCountStmt->execute($auditParams);
    $auditTotal = (int)$auditCountStmt->fetchColumn();
    $auditTotalPages = max(1, (int)ceil($auditTotal / $auditPageSize));
    $auditPage = min($auditPage, $auditTotalPages);
    $auditOffset = ($auditPage - 1) * $auditPageSize;
    $auditStmt = $pdo->prepare(
        "SELECT a.id,a.action,a.details,a.created_at,a.user_id,
                CASE WHEN LOWER(TRIM(u.full_name))='beanstack administrator' THEN 'Beanstack Admin'
                     ELSE u.full_name END AS full_name,u.username,u.role"
        . $auditFrom . $auditFilterSql
        . ' ORDER BY a.created_at DESC,a.id DESC LIMIT ' . $auditPageSize . ' OFFSET ' . $auditOffset
    );
    $auditStmt->execute($auditParams);
    $auditLogs = $auditStmt->fetchAll(PDO::FETCH_ASSOC);
}
$auditFirstRecord = $auditTotal > 0 ? (($auditPage - 1) * $auditPageSize) + 1 : 0;
$auditLastRecord = min($auditPage * $auditPageSize, $auditTotal);
$auditQueryBase = [
    'page' => 'audit_logs',
    'audit_start_date' => $auditStartDate,
    'audit_end_date' => $auditEndDate,
    'audit_action' => $auditAction,
    'audit_search' => $auditSearch,
];
$auditPageUrl = static function (int $pageNumber) use ($auditQueryBase): string {
    return 'index.php?' . http_build_query($auditQueryBase + ['audit_page' => $pageNumber]);
};
?>
<div class="audit-page-content">
<div class="page-heading"><div><span class="eyebrow">SECURITY &amp; ACCOUNTABILITY</span><h1>Audit Logs</h1><p>Review and search recorded changes and order activity in BeanStack.</p></div><button type="button" class="btn btn-outline section-print-button audit-print-button" data-audit-print aria-label="Print filtered Audit Logs" title="Print filtered Audit Logs"><span class="print-button-icon" aria-hidden="true">🖨</span></button></div>
<section class="panel table-panel audit-log-section" id="auditLogsSection">
  <div class="table-toolbar"><div><h2>Audit activity</h2><p class="muted">Filters work together · 30 events per page</p></div><span class="status status-admin"><?= number_format($auditTotal) ?> matching records</span></div>
  <form method="get" action="index.php" class="audit-filter-controls" data-date-range-form="audit" data-audit-live-filters>
    <input type="hidden" name="page" value="audit_logs">
    <div class="audit-date-range beanstack-date-range-shell">
      <label class="audit-range-heading">Date range</label>
      <div class="beanstack-date-range-presets" role="group" aria-label="Quick date ranges">
        <button type="button" data-range-preset="today">Today</button>
        <button type="button" data-range-preset="last7">Last 7 days</button>
        <button type="button" data-range-preset="month">This month</button>
        <button type="button" data-range-preset="custom" aria-haspopup="dialog" aria-controls="auditCustomRangeModal">Custom</button>
      </div>
    </div>
    <div class="audit-action-filter"><label for="auditAction">Action</label><select id="auditAction" name="audit_action"><option value="">All actions</option><?php foreach($auditActionTypes as $actionOption): ?><option value="<?= e($actionOption) ?>" <?= $auditAction === $actionOption ? 'selected' : '' ?>><?= e($actionOption) ?></option><?php endforeach; ?></select></div>
    <div class="audit-search-filter"><label for="auditSearch">Search details</label><input type="search" id="auditSearch" name="audit_search" maxlength="160" value="<?= e($auditSearch) ?>" placeholder="Search action, user, or details"></div>
    <div class="audit-custom-range-modal" id="auditCustomRangeModal" data-custom-range-modal aria-hidden="true">
      <section class="audit-custom-range-card" role="dialog" aria-modal="true" aria-labelledby="auditCustomRangeTitle">
        <header class="audit-custom-range-heading">
          <div><span class="eyebrow">CUSTOM FILTER</span><h2 id="auditCustomRangeTitle">Choose a date range</h2><p>Select the start and end dates for audit activity.</p></div>
          <button type="button" class="icon-button" data-range-close aria-label="Close date range">×</button>
        </header>
        <div class="audit-custom-range-fields audit-date-inputs">
          <div><label for="auditStartDate">From</label><input type="date" id="auditStartDate" name="audit_start_date" data-range-start value="<?= e($auditStartDate) ?>"></div>
          <span class="audit-date-separator beanstack-date-range-divider" aria-hidden="true"></span>
          <div><label for="auditEndDate">To</label><input type="date" id="auditEndDate" name="audit_end_date" data-range-end value="<?= e($auditEndDate) ?>"></div>
        </div>
        <p class="audit-custom-range-error" data-range-error role="alert" hidden></p>
        <footer class="audit-custom-range-actions">
          <button type="button" class="btn btn-outline" data-range-close>Cancel</button>
          <button type="submit" class="btn">Apply date range</button>
        </footer>
      </section>
    </div>
  </form>
  <?php if($auditRangeError !== ''): ?><p class="form-note audit-filter-error" role="alert"><?= e($auditRangeError) ?></p><?php endif; ?>
  <form method="post" action="index.php?page=audit_logs" class="audit-bulk-toolbar" id="auditDeleteLogsForm" data-audit-delete-form data-audit-total="<?= $auditTotal ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="delete_audit_logs">
    <input type="hidden" name="audit_start_date" value="<?= e($auditStartDate) ?>">
    <input type="hidden" name="audit_end_date" value="<?= e($auditEndDate) ?>">
    <input type="hidden" name="audit_action" value="<?= e($auditAction) ?>">
    <input type="hidden" name="audit_search" value="<?= e($auditSearch) ?>">
    <label class="audit-select-all-label">
      <input type="checkbox" name="delete_all_filtered" value="1" data-audit-select-all <?= $auditTotal === 0 || $auditRangeError !== '' ? 'disabled' : '' ?>>
      <span>Select all <?= number_format($auditTotal) ?> matching records across all pages</span>
    </label>
    <button type="submit" class="btn audit-delete-button" data-audit-delete-button>Delete selected</button>
  </form>
  <p class="audit-results-summary" aria-live="polite">Showing <?= $auditFirstRecord ?>–<?= $auditLastRecord ?> of <?= number_format($auditTotal) ?></p>
  <div class="table-scroll"><table class="audit-log-table"><thead><tr><th class="audit-select-cell" aria-label="Select audit record"></th><th>Date &amp; Time</th><th>User</th><th>Action</th><th>View</th></tr></thead><tbody>
  <?php foreach($auditLogs as $log):
      $actionLabel=(string)$log['action'];
      $actionLower=strtolower($actionLabel);
      if (strpos($actionLower,'delete')!==false) {
          $auditActionClass='audit-action-danger';
      } elseif (strpos($actionLower,'archive')!==false||strpos($actionLower,'cancel')!==false||strpos($actionLower,'stock out')!==false||strpos($actionLower,'waste')!==false) {
          $auditActionClass='audit-action-warning';
      } elseif (strpos($actionLower,'update')!==false||strpos($actionLower,'rename')!==false||strpos($actionLower,'change')!==false||strpos($actionLower,'convert')!==false||strpos($actionLower,'adjustment')!==false||strpos($actionLower,'unpublished')!==false) {
          $auditActionClass='audit-action-update';
      } elseif (strpos($actionLower,'creat')!==false||strpos($actionLower,'complet')!==false||strpos($actionLower,'confirm')!==false||strpos($actionLower,'publish')!==false||strpos($actionLower,'sent')!==false||strpos($actionLower,'registered')!==false||strpos($actionLower,'stock in')!==false) {
          $auditActionClass='audit-action-success';
      } else {
          $auditActionClass='audit-action-neutral';
      }
      $auditRole=($log['role'] ?? '') === 'admin' ? 'admin' : ((($log['role'] ?? '') === 'staff') ? 'staff' : '');
      $auditRoleLabel=$auditRole === 'admin' ? 'Administrator' : ($auditRole === 'staff' ? 'Staff member' : '');
      $auditUserName=(string)($log['full_name'] ?? 'Unknown user');
      $auditUsername=(string)($log['username'] ?? '');
      $showAuditUsername=$auditUsername !== '' && strcasecmp(trim($auditUsername),trim($auditUserName)) !== 0 && !($auditRole === 'admin' && strcasecmp(trim($auditUsername),'admin') === 0);
      $auditUserParts=preg_split('/\s+/',trim($auditUserName),-1,PREG_SPLIT_NO_EMPTY);
      $auditUserInitials=$auditUserName === 'Unknown user' ? '?' : strtoupper(substr($auditUserParts[0] ?? $auditUserName,0,1));
      $auditUserIdentity=$auditUserName . ($showAuditUsername ? ' · ' . $auditUsername : '') . ($auditRoleLabel !== '' ? ' · ' . $auditRoleLabel : '');
      $hasOrderDetails=in_array($actionLabel,['POS Checkout Completed','Order Confirmed','Order Cancelled'],true)&&preg_match('/\border #[1-9][0-9]*\b/i',(string)$log['details']); ?>
    <tr>
      <td class="audit-select-cell"><input type="checkbox" name="audit_ids[]" value="<?= (int)$log['id'] ?>" form="auditDeleteLogsForm" data-audit-select-row aria-label="Select audit record <?= (int)$log['id'] ?>"></td>
      <td class="audit-timestamp"><?= e((new DateTimeImmutable($log['created_at'], new DateTimeZone('Asia/Manila')))->format('M d, Y · h:i A')) ?></td>
      <td class="audit-user-cell">
        <div class="audit-user-identity">
          <span class="audit-user-avatar" aria-hidden="true"><?= e($auditUserInitials) ?></span>
          <div class="audit-user-copy">
            <strong><?= e($auditUserName) ?></strong>
            <?php if ($showAuditUsername): ?><small class="audit-user-username"><?= e($auditUsername) ?></small><?php endif; ?>
            <?php if ($auditRoleLabel !== ''): ?><span class="audit-user-role audit-user-role-<?= e($auditRole) ?>"><?= e($auditRoleLabel) ?></span><?php endif; ?>
          </div>
        </div>
      </td>
      <td><span class="status audit-action-badge <?= $auditActionClass ?>"><?= e($actionLabel) ?></span></td>
      <td><button type="button" class="btn btn-small btn-outline audit-details-button" data-audit-open data-audit-id="<?= (int)$log['id'] ?>" data-audit-action="<?= e($actionLabel) ?>" data-audit-user="<?= e($auditUserIdentity) ?>" data-audit-date="<?= e((new DateTimeImmutable($log['created_at'], new DateTimeZone('Asia/Manila')))->format('M d, Y · h:i A')) ?>" data-audit-details="<?= e($log['details'] ?? '') ?>" data-audit-order="<?= $hasOrderDetails ? 'true' : 'false' ?>"><svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M4.25 3.75h7.5l4 4v8.5a1 1 0 0 1-1 1h-10.5a1 1 0 0 1-1-1v-11.5a1 1 0 0 1 1-1Z"></path><path d="M11.5 3.9v4h4M6.5 11h7M6.5 13.75h4.25"></path></svg><span>Details</span></button></td>
    </tr>
  <?php endforeach; ?>
  <?php if(!$auditLogs): ?><tr><td colspan="5" class="empty-cell"><?= $auditRangeError !== '' ? 'Correct the filters to view audit events.' : 'No audit events match the selected filters.' ?></td></tr><?php endif; ?>
  </tbody></table></div>
  <?php if($auditTotalPages > 1): ?><nav class="audit-pagination" aria-label="Audit log pages"><span>Page <?= $auditPage ?> of <?= $auditTotalPages ?></span><?php if($auditPage > 1): ?><a class="btn btn-outline btn-small" href="<?= e($auditPageUrl($auditPage - 1)) ?>" rel="prev">Previous</a><?php endif; ?><?php if($auditPage < $auditTotalPages): ?><a class="btn btn-outline btn-small" href="<?= e($auditPageUrl($auditPage + 1)) ?>" rel="next">Next</a><?php endif; ?></nav><?php endif; ?>
</section>
</div>

<dialog class="audit-detail-backdrop" id="auditDetailModal" aria-labelledby="auditDetailTitle">
  <section class="audit-detail-card"><header class="audit-detail-header"><div class="audit-detail-title-group"><span class="audit-detail-title-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M7 7h10l-3-3M17 17H7l3 3"></path><path d="M17 7v4a5 5 0 0 1-5 5H7M7 17v-4a5 5 0 0 1 5-5h5"></path></svg></span><div><span class="eyebrow">AUDIT EVENT</span><h1 id="auditDetailTitle">Change details</h1></div></div><button type="button" class="icon-button" data-audit-close aria-label="Close change details" autofocus>×</button></header><div class="audit-detail-content" id="auditDetailContent"></div><footer class="audit-detail-footer"><button type="button" class="btn btn-outline" data-audit-close>Close</button></footer></section>
</dialog>
<dialog class="audit-delete-confirm-dialog" id="auditDeleteConfirmModal" aria-labelledby="auditDeleteConfirmTitle" aria-describedby="auditDeleteConfirmMessage">
  <section class="audit-delete-confirm-card">
    <header class="audit-delete-confirm-header">
      <span class="audit-delete-confirm-icon" aria-hidden="true">!</span>
      <div><span class="eyebrow">CONFIRM DELETION</span><h1 id="auditDeleteConfirmTitle">Delete audit logs?</h1></div>
      <button type="button" class="icon-button" data-audit-delete-cancel aria-label="Close deletion confirmation">×</button>
    </header>
    <p id="auditDeleteConfirmMessage"></p>
    <footer class="audit-delete-confirm-actions">
      <button type="button" class="btn btn-outline" data-audit-delete-cancel autofocus>Cancel</button>
      <button type="button" class="btn audit-delete-confirm-action" data-audit-delete-confirm>Delete records</button>
    </footer>
  </section>
</dialog>
<script>
(function(){
  var modal=document.getElementById('auditDetailModal');
  var content=document.getElementById('auditDetailContent');
  var title=document.getElementById('auditDetailTitle');
  if(!modal||!content||!title)return;
  var requestController=null;
  function addText(parent,tag,className,text){
    var element=document.createElement(tag);
    if(className)element.className=className;
    element.textContent=text;
    parent.appendChild(element);
    return element;
  }
  function addTable(parent,headers,rows){
    var wrap=document.createElement('div');
    wrap.className='audit-detail-table-wrap';
    var table=document.createElement('table');
    var head=document.createElement('thead');
    var headRow=document.createElement('tr');
    headers.forEach(function(label){addText(headRow,'th','',label);});
    head.appendChild(headRow);
    var body=document.createElement('tbody');
    rows.forEach(function(values){
      var row=document.createElement('tr');
      values.forEach(function(value){addText(row,'td','',String(value));});
      body.appendChild(row);
    });
    table.append(head,body);
    wrap.appendChild(table);
    parent.appendChild(wrap);
  }
  function closeModal(){
    if(requestController){requestController.abort();requestController=null;}
    if(modal.open)modal.close();
  }
  function formatAuditChangeValue(value){
    var text=String(value);
    return text.replace(/(\d+)\.(\d*?)0+(?=\s+[A-Za-zµμ]+)/g,function(match,whole,fraction){
      return whole+(fraction?'.'+fraction:'');
    });
  }
  function parseAuditDetails(raw){
    try{
      var payload=JSON.parse(raw);
      if(payload&&typeof payload==='object'&&typeof payload.summary==='string'&&Array.isArray(payload.changes)){
        return {
          summary:payload.summary,
          changes:payload.changes.filter(function(change){
            return change&&typeof change==='object'&&typeof change.label==='string'
              &&change.before!==undefined&&change.after!==undefined;
          })
        };
      }
    }catch(error){}
    var changes=[];
    var categoryChange=raw.match(/(?:Ingredient category renamed from|Renamed recipe category)\s+"([^"]+)"\s+to\s+"([^"]+)"/i);
    if(categoryChange){
      changes.push({label:'Category name',before:categoryChange[1],after:categoryChange[2]});
    }
    var conversionChange=raw.match(/converted from\s+(.+?)\s+to\s+(.+?);\s+factor:/i);
    if(conversionChange){
      changes.push({label:'Current stock',before:conversionChange[1],after:conversionChange[2]});
      var unitChange=raw.match(/converted from\s+[\d.]+\s+(.+?)\s+to\s+[\d.]+\s+(.+?);\s+factor:/i);
      if(unitChange)changes.push({label:'Unit',before:unitChange[1],after:unitChange[2]});
      var minimumChange=raw.match(/minimum stock:\s+(.+?)\s+to\s+(.+?);\s+user ID:/i);
      if(minimumChange)changes.push({label:'Minimum stock',before:minimumChange[1],after:minimumChange[2]});
    }
    return {summary:raw||'No details recorded.',changes:changes};
  }
  function addChangeComparison(parent,changes){
    var comparison=document.createElement('div');
    comparison.className='audit-change-comparison';
    ['Before','After'].forEach(function(heading,index){
      var panel=document.createElement('section');
      panel.className='audit-change-panel';
      addText(panel,'h3','audit-change-panel-heading',heading);
      var list=document.createElement('dl');
      list.className='audit-change-list';
      changes.forEach(function(change){
        var changed=String(change.before)!==String(change.after);
        var item=document.createElement('div');
        item.className='audit-change-item'+(changed?' is-changed':'');
        addText(item,'dt','audit-change-label',String(change.label||'Changed detail'));
        addText(item,'dd','audit-change-value',formatAuditChangeValue(index===0?change.before:change.after));
        list.appendChild(item);
      });
      panel.appendChild(list);
      comparison.appendChild(panel);
      if(index===0)addText(comparison,'span','audit-change-direction','→').setAttribute('aria-hidden','true');
    });
    parent.appendChild(comparison);
  }
  function addLegacyComparison(parent,summary){
    var comparison=document.createElement('div');
    comparison.className='audit-change-comparison audit-change-comparison-legacy';
    [['Before','Previous values were not recorded.'],['After',summary]].forEach(function(state,index){
      var panel=document.createElement('section');
      panel.className='audit-change-panel';
      addText(panel,'h3','audit-change-panel-heading',state[0]);
      addText(panel,'p','audit-change-value',state[1]);
      comparison.appendChild(panel);
      if(index===0)addText(comparison,'span','audit-change-direction','→').setAttribute('aria-hidden','true');
    });
    parent.appendChild(comparison);
    addText(parent,'p','audit-change-unavailable','This event predates before-and-after snapshots.');
  }
  function openModal(button){
    title.textContent='Change details';
    content.replaceChildren();
    var details=parseAuditDetails(button.dataset.auditDetails||'');
    addText(content,'p','audit-event-meta',(button.dataset.auditDate||'')+' · '+(button.dataset.auditUser||'Unknown user'));
    if(details.changes.length){
      addText(content,'p','audit-event-description',details.summary);
      addChangeComparison(content,details.changes);
    }else{
      addLegacyComparison(content,details.summary);
    }
    modal.showModal();
    if(button.dataset.auditOrder!=='true')return;
    var loading=addText(content,'p','audit-order-loading','Loading saved order details…');
    var controller=new AbortController();
    requestController=controller;
    var query=new URLSearchParams({page:'audit_logs',audit_order_details:button.dataset.auditId});
    fetch('index.php?'+query.toString(),{headers:{Accept:'application/json'},credentials:'same-origin',signal:controller.signal})
      .then(function(response){return response.json().then(function(data){if(!response.ok||!data.success)throw new Error(data.message||'Order details could not be loaded.');return data;});})
      .then(function(data){
        if(!modal.open)return;
        loading.remove();
        addText(content,'h3','audit-order-heading','Order #'+data.order.id+' · '+data.order.status);
        addText(content,'p','audit-event-meta','Created '+data.order.created_at+' by '+data.order.created_by+' · Processed by '+data.event.processed_by);
        addTable(content,['Saved product snapshot','Quantity'],(data.items||[]).map(function(item){return [item.product,item.quantity];}));
        addText(content,'h4','audit-order-subheading','Recorded ingredient deductions');
        if(data.deductions&&data.deductions.length){
          addTable(content,['Ingredient','Quantity','Recorded at','Recorded by'],data.deductions.map(function(row){return [row.ingredient,row.quantity+' '+row.unit,row.date,row.recorded_by];}));
        }else addText(content,'p','audit-order-empty','No linked ingredient deduction transactions are recorded for this order.');
        if(data.reversals&&data.reversals.length){
          addText(content,'h4','audit-order-subheading','Recorded cancellation reversals');
          addTable(content,['Ingredient','Quantity','Recorded at'],data.reversals.map(function(row){return [row.ingredient,row.quantity+' '+row.unit,row.date];}));
        }
      })
      .catch(function(error){
        if(error.name==='AbortError'||!modal.open)return;
        loading.textContent=error.message||'Order details could not be loaded. Please try again.';
        loading.classList.add('audit-order-error');
      })
      .finally(function(){if(requestController===controller)requestController=null;});
  }
  document.querySelectorAll('[data-audit-open]').forEach(function(button){button.addEventListener('click',function(){openModal(button);});});
  modal.querySelectorAll('[data-audit-close]').forEach(function(button){button.addEventListener('click',closeModal);});
  modal.addEventListener('click',function(event){if(event.target===modal)closeModal();});
  modal.addEventListener('cancel',function(){
    if(requestController){requestController.abort();requestController=null;}
  });

  var deleteForm=document.querySelector('[data-audit-delete-form]');
  if(deleteForm){
    var selectAll=deleteForm.querySelector('[data-audit-select-all]');
    var deleteButton=deleteForm.querySelector('[data-audit-delete-button]');
    var deleteConfirmModal=document.getElementById('auditDeleteConfirmModal');
    var deleteConfirmMessage=document.getElementById('auditDeleteConfirmMessage');
    var deleteConfirmButton=deleteConfirmModal&&deleteConfirmModal.querySelector('[data-audit-delete-confirm]');
    var rowSelections=Array.from(document.querySelectorAll('[data-audit-select-row]'));
    var matchingCount=Number(deleteForm.dataset.auditTotal)||0;
    var deletionConfirmed=false;
    function syncRowSelection(){
      rowSelections.forEach(function(input){
        if(selectAll&&selectAll.checked){
          input.checked=true;
          input.removeAttribute('name');
        }else{
          input.setAttribute('name','audit_ids[]');
        }
      });
    }
    function syncDeleteButton(){
      var selectedCount=selectAll&&selectAll.checked
        ?matchingCount
        :rowSelections.filter(function(input){return input.checked;}).length;
      deleteButton.disabled=selectedCount===0;
    }
    if(selectAll){
      selectAll.addEventListener('change',function(){
        if(!selectAll.checked){
          rowSelections.forEach(function(input){input.checked=false;});
        }
        syncRowSelection();
        syncDeleteButton();
      });
    }
    rowSelections.forEach(function(input){
      input.addEventListener('change',function(){
        if(selectAll&&selectAll.checked)selectAll.checked=false;
        syncRowSelection();
        syncDeleteButton();
      });
    });
    deleteForm.addEventListener('submit',function(event){
      if(deletionConfirmed){
        deletionConfirmed=false;
        return;
      }
      var selectedCount=selectAll&&selectAll.checked
        ?matchingCount
        :rowSelections.filter(function(input){return input.checked;}).length;
      if(selectedCount<1){
        event.preventDefault();
        return;
      }
      var scope=selectAll&&selectAll.checked
        ?'all '+selectedCount+' records matching the active filters across all pages'
        :selectedCount+' selected record'+(selectedCount===1?'':'s');
      event.preventDefault();
      if(!deleteConfirmModal||!deleteConfirmMessage||!deleteConfirmButton)return;
      deleteConfirmMessage.textContent='Delete '+scope+'? This cannot be undone. A deletion event will be added to the audit history.';
      deleteConfirmModal.showModal();
    });
    if(deleteConfirmModal&&deleteConfirmButton){
      deleteConfirmModal.querySelectorAll('[data-audit-delete-cancel]').forEach(function(button){
        button.addEventListener('click',function(){deleteConfirmModal.close();});
      });
      deleteConfirmButton.addEventListener('click',function(){
        deletionConfirmed=true;
        deleteConfirmModal.close();
        if(typeof deleteForm.requestSubmit==='function')deleteForm.requestSubmit();
        else deleteForm.submit();
      });
    }
    syncDeleteButton();
  }

  var auditFilterForm=document.querySelector('[data-audit-live-filters]');
  if(auditFilterForm){
    var auditSearchInput=auditFilterForm.querySelector('[name="audit_search"]');
    var auditActionSelect=auditFilterForm.querySelector('[name="audit_action"]');
    var searchSubmitTimer=null;
    function submitAuditFilters(){
      if(typeof auditFilterForm.requestSubmit==='function')auditFilterForm.requestSubmit();
      else auditFilterForm.submit();
    }
    if(auditSearchInput){
      auditSearchInput.addEventListener('input',function(){
        window.clearTimeout(searchSubmitTimer);
        searchSubmitTimer=window.setTimeout(submitAuditFilters,400);
      });
    }
    if(auditActionSelect){
      auditActionSelect.addEventListener('change',function(){
        window.clearTimeout(searchSubmitTimer);
        submitAuditFilters();
      });
    }
  }

  var printButton=document.querySelector('[data-audit-print]');
  var auditPrintSection=document.getElementById('auditLogsSection');
  if(printButton&&auditPrintSection){
    printButton.addEventListener('click',function(){
      var root=document.createElement('div');
      root.id='beanstackPrintRoot';
      var banner=document.createElement('header');
      banner.className='print-document-header';
      var brand=document.createElement('strong');
      brand.textContent='BeanStack · Audit Logs';
      var stamp=document.createElement('span');
      stamp.textContent='Printed '+new Date().toLocaleString('en-PH',{timeZone:'Asia/Manila',dateStyle:'medium',timeStyle:'short'});
      banner.append(brand,stamp);
      var clone=auditPrintSection.cloneNode(true);
      clone.querySelectorAll('button,a,form,.audit-filter-controls,.audit-pagination,.audit-detail-backdrop,.audit-details-button').forEach(function(element){element.remove();});
      clone.querySelectorAll('.audit-select-cell input').forEach(function(element){element.remove();});
      clone.querySelectorAll('.audit-results-summary').forEach(function(element){element.remove();});
      var filterSummary=document.createElement('p');
      filterSummary.className='muted';
      var params=new URLSearchParams(window.location.search);
      var filterText=[];
      if(params.get('audit_start_date'))filterText.push('From '+params.get('audit_start_date'));
      if(params.get('audit_end_date'))filterText.push('To '+params.get('audit_end_date'));
      var actionFilter=document.getElementById('auditAction');
      if(params.get('audit_action'))filterText.push('Action '+(actionFilter&&actionFilter.selectedOptions[0]?actionFilter.selectedOptions[0].textContent.trim():params.get('audit_action')));
      if(params.get('audit_search'))filterText.push('Search '+params.get('audit_search'));
      filterSummary.textContent='Audit Logs '+(filterText.length ? '· ' + filterText.join(' · ') : '· all users, all actions');
      clone.insertBefore(filterSummary, clone.firstChild);
      var shell=document.createElement('div');
      shell.className='app-shell print-app-shell';
      shell.appendChild(clone);
      root.append(banner,shell);
      document.body.appendChild(root);
      document.body.classList.add('beanstack-print-active');
      var cleanup=function(){
        document.body.classList.remove('beanstack-print-active');
        root.remove();
        window.removeEventListener('afterprint',cleanup);
      };
      window.addEventListener('afterprint',cleanup,{once:true});
      window.print();
      setTimeout(cleanup, 1200);
    });
  }
})();
</script>
