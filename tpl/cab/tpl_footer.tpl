<footer class="footer">
  <div class="d-sm-flex justify-content-center justify-content-sm-between">
    <span class="text-muted text-center text-sm-left d-block d-sm-inline-block">Copyright &copy; <?=$viewSettings['siteName']?> <?=date("Y")?>. <a href="/changelog" title="Посмотреть список изменений">Версия <?=htmlspecialchars($crm_version_num, ENT_QUOTES, 'UTF-8')?><?php if ($crm_version_date !== ''): ?> от <?=htmlspecialchars($crm_version_date, ENT_QUOTES, 'UTF-8')?><?php endif; ?></a></span>
  </div>
</footer>
