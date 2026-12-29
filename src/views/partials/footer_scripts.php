<?php
if (!isset($assets_path)) {
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    if (basename($docRoot) === 'public' || (file_exists($docRoot . '/assets/css/style.css'))) {
        $assets_path = '/assets/';
        $index_path  = '/index.php';
        $logout_path = '/logout.php';
        $view_path   = '/src/views/';
    } elseif (file_exists($docRoot . '/public/assets/css/style.css')) {
        $assets_path = '/public/assets/';
        $index_path  = '/public/index.php';
        $logout_path = '/public/logout.php';
        $view_path   = '/src/views/';
    } else {
        $current_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $is_public = (basename($current_dir) === 'public');
        $assets_path = $is_public ? 'assets/' : '../../../public/assets/';
        $index_path  = $is_public ? 'index.php' : '../../../public/index.php';
        $logout_path = $is_public ? 'logout.php' : '../../../public/logout.php';
        $view_path   = $is_public ? '../src/views/' : '../';
    }
}
?>
<script src="<?= $assets_path ?>js/jquery-3.6.0.min.js"></script>
<script src="<?= $assets_path ?>js/feather.min.js"></script>
<script src="<?= $assets_path ?>js/jquery.slimscroll.min.js"></script>
<script src="<?= $assets_path ?>js/jquery.dataTables.min.js"></script>
<script src="<?= $assets_path ?>js/dataTables.bootstrap4.min.js"></script>
<script src="<?= $assets_path ?>js/bootstrap.bundle.min.js"></script>
<script src="<?= $assets_path ?>plugins/select2/js/select2.min.js"></script>
<script src="<?= $assets_path ?>js/smart_product_search.js"></script>
<script src="<?= $assets_path ?>js/moment.min.js"></script>
<script src="<?= $assets_path ?>js/bootstrap-datetimepicker.min.js"></script>
<script src="<?= $assets_path ?>plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="<?= $assets_path ?>plugins/sweetalert/sweetalerts.min.js"></script>
<script src="<?= $assets_path ?>js/script.js"></script>
<script>
  setTimeout(function() {
    var loader = document.getElementById('global-loader');
    if (loader) {
      loader.style.display = 'none';
    }
  }, 200);
</script>
