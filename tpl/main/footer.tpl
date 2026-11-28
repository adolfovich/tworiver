  </div>
  <!-- /.container -->

  <!-- Footer -->
  <footer class="py-5 bg-dark">
    <div class="container">
      <p class="m-0 text-center text-white">Copyright &copy; <?=$viewSettings['siteName']?> <?=date("Y")?>. <a href="/changelog" title="Посмотреть список изменений">Версия <?=htmlspecialchars($crm_version_num, ENT_QUOTES, 'UTF-8')?><?php if ($crm_version_date !== ''): ?> от <?=htmlspecialchars($crm_version_date, ENT_QUOTES, 'UTF-8')?><?php endif; ?></a></p>
    </div>
    <!-- /.container -->
  </footer>

  <!-- Bootstrap core JavaScript -->
  <script src="vendor/jquery/jquery.min.js"></script>
  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <link rel="stylesheet" href="js/lightzoom/style.css" type="text/css">
  <script type="text/javascript" src="js/lightzoom/lightzoom.js"></script>
  <script type="text/javascript">jQuery('.lightzoom').lightzoom({speed: 400, viewTitle: true, isOverlayClickClosing: true, isWindowClickClosing: true});</script>

  <?php
  if (isset($message)) {
      ?>
      <script type="text/javascript">
          //Swal.fire({type: "<?=$message['type']?>",text: "<?=$message['msg']?>"})ж
          $('#messageText').text('<?=$message['msg']?>');
          $('#modalMessage').modal('show');
      </script>
      <?php
  }
  ?>
</body>

</html>
