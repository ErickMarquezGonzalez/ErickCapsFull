
  <footer class="pie">
    <div class="contenedor">
      <a href="<?= e(url('index.php')) ?>" class="logo">ERICK CAP’S</a>
      <ul class="pie-redes">
        <li>
          <a href="<?= e(config_valor('instagram', 'https://www.instagram.com/')) ?>" class="boton-icono">
            <img src="<?= e(url('img/icono-instagram.svg')) ?>" alt="Instagram" width="24" height="24">
          </a>
        </li>
        <li>
          <a href="<?= e(config_valor('tiktok', 'https://www.tiktok.com/')) ?>" class="boton-icono">
            <img src="<?= e(url('img/icono-tiktok.svg')) ?>" alt="TikTok" width="24" height="24">
          </a>
        </li>
      </ul>
      <small>© <?= date('Y') ?> Erick Cap’s. Todos los derechos reservados.</small>
    </div>
  </footer>

<?php $js = array_merge(['menu'], $js ?? []); ?>
  <script type="importmap"><?= json_encode(['imports' => ['comun' => url('js/comun.js') . '?v=' . filemtime(__DIR__ . '/../js/comun.js')]], JSON_UNESCAPED_SLASHES) ?></script>
<?php foreach ($js as $archivo): ?>
  <script type="module" src="<?= e(url("js/$archivo.js") . '?v=' . filemtime(__DIR__ . "/../js/$archivo.js")) ?>"></script>
<?php endforeach; ?>
</body>
</html>
