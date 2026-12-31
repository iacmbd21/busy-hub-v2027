<?php
$maxSales=max(array_map(static fn(array $day): float=>(float)$day['sales'],$salesHistory));
$chartPoints=[];
foreach($salesHistory as $index=>$day){
    $x=count($salesHistory)>1?round($index*300/(count($salesHistory)-1),1):150;
    $y=round(72-((float)$day['sales']/max(1,$maxSales))*56,1);
    $chartPoints[]=$x.','.$y;
}
$chartLine=implode(' ',$chartPoints);
$chartArea=$chartLine.' 300,82 0,82';
$statusLabels=['pending'=>'Pendiente','accepted'=>'Aceptado','processing'=>'En preparación','ready_to_ship'=>'Listo para envío','shipped'=>'Enviado','delivered'=>'Entregado','completed'=>'Completado','cancelled'=>'Cancelado','rejected'=>'Rechazado','returned'=>'Devuelto','refunded'=>'Reembolsado'];
?>
<div class="vendor-portal">
  <?php $vendorActivePage='dashboard'; require __DIR__.'/../vendor/_navigation.php'; ?>

  <main class="vendor-main">
    <div class="vendor-heading">
      <div><div class="vendor-eyebrow">PANEL DE CONTROL <span>/</span> RESUMEN</div><h1>Dashboard</h1></div>
      <div class="vendor-heading-actions"><span class="vendor-status-pill <?= $vendor['status']==='active'?'is-active':'is-pending' ?>"><span></span><?= $vendor['status']==='active'?'Tienda activa':'En revisión' ?></span><a class="vendor-primary-button" href="<?= e(url('/vendor/products/create')) ?>"><i class="bi bi-plus-lg"></i> Nuevo producto</a></div>
    </div>

    <?php if($vendor['status']!=='active'): ?><div class="vendor-review-notice"><i class="bi bi-info-circle-fill"></i><span>Tu cuenta está pendiente de aprobación. Podrás publicar productos cuando el equipo la apruebe.</span></div><?php endif; ?>

    <section class="vendor-kpis" aria-label="Resumen de la tienda">
      <article class="vendor-kpi"><div class="vendor-kpi-top"><span>Ventas de hoy</span><i class="bi bi-currency-exchange"></i></div><strong><?= money($stats['sales_today']) ?></strong><small><span class="kpi-muted">Total pagado hoy</span></small><div class="kpi-spark spark-sales"><svg viewBox="0 0 94 32" preserveAspectRatio="none"><polyline points="0,24 13,19 24,23 37,12 48,18 59,8 70,13 82,5 94,8"/></svg></div></article>
      <article class="vendor-kpi"><div class="vendor-kpi-top"><span>Pedidos hoy</span><i class="bi bi-receipt"></i></div><strong><?= (int)$stats['orders_today'] ?></strong><small><span class="kpi-muted">Pedidos de tu tienda</span></small><div class="kpi-icon-bubble bubble-blue"><i class="bi bi-bag-check"></i></div></article>
      <article class="vendor-kpi"><div class="vendor-kpi-top"><span>Clientes recientes</span><i class="bi bi-people"></i></div><strong><?= (int)$stats['customers_week'] ?></strong><small><span class="kpi-muted">Últimos 7 días</span></small><div class="kpi-icon-bubble bubble-purple"><i class="bi bi-person-plus"></i></div></article>
      <article class="vendor-kpi"><div class="vendor-kpi-top"><span>Productos activos</span><i class="bi bi-box-seam"></i></div><strong><?= (int)$stats['products_active'] ?><small class="kpi-total">/ <?= (int)$stats['products_total'] ?></small></strong><small><span class="kpi-muted"><?= (int)$stats['products_pending'] ?> en revisión</span></small><div class="kpi-icon-bubble bubble-teal"><i class="bi bi-boxes"></i></div></article>
    </section>

    <section class="vendor-dashboard-grid">
      <div class="vendor-dashboard-primary">
        <article class="vendor-panel vendor-catalog-panel" id="catalogo">
          <div class="vendor-panel-heading"><div><h2>Catálogo de productos</h2><p>Tus productos publicados en la tienda</p></div><a href="<?= e(url('/vendor/products')) ?>" class="vendor-text-link">Ver catálogo completo <i class="bi bi-arrow-up-right"></i></a></div>
          <div class="vendor-product-grid">
            <?php foreach($products as $product): ?>
              <a class="vendor-product-card" href="<?= e(url('/vendor/products/edit?id='.$product['id'])) ?>">
                <div class="vendor-product-image">
                  <?php if(!empty($product['image_path'])): ?><img src="<?= e(url('/uploads/products/'.$product['image_path'])) ?>" alt="<?= e($product['name']) ?>"><?php else: ?><i class="bi bi-image"></i><?php endif; ?>
                  <span class="vendor-product-status">Activo</span>
                </div>
                <div class="vendor-product-info"><strong><?= e($product['name']) ?></strong><span class="vendor-product-price"><?= money($product['selling_price']??0) ?></span><small>Stock: <?= (int)($product['stock_quantity']??0) ?></small></div>
                <span class="vendor-product-cart"><i class="bi bi-pencil"></i></span>
              </a>
            <?php endforeach; ?>
            <?php if(!$products): ?><div class="vendor-empty-products"><i class="bi bi-box-seam"></i><span>Aún no tienes productos publicados.</span><a href="<?= e(url('/vendor/products/create')) ?>">Agrega tu primer producto</a></div><?php endif; ?>
          </div>
          <a href="<?= e(url('/vendor/products')) ?>" class="vendor-catalog-footer">Administrar todos los productos <i class="bi bi-arrow-right"></i></a>
        </article>

        <section class="vendor-lower-grid">
          <article class="vendor-panel vendor-sales-panel" id="ventas">
            <div class="vendor-panel-heading"><div><h2>Ventas y rendimiento</h2><p>Resumen de los últimos 7 días</p></div><span class="vendor-select-label">Últimos 7 días <i class="bi bi-chevron-down"></i></span></div>
            <div class="vendor-chart-total"><?= money(array_sum(array_column($salesHistory,'sales'))) ?><small> Ventas pagadas</small></div>
            <div class="vendor-chart"><svg viewBox="0 0 300 90" preserveAspectRatio="none" role="img" aria-label="Ventas de los últimos siete días">
              <defs><linearGradient id="vendorSalesGradient" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#36bdf4" stop-opacity=".23"/><stop offset="100%" stop-color="#36bdf4" stop-opacity="0"/></linearGradient></defs>
              <path class="vendor-chart-area" d="M<?= str_replace(' ', ' L', $chartLine) ?> L300,82 L0,82 Z"/>
              <polyline class="vendor-chart-line" points="<?= e($chartLine) ?>"/>
              <?php foreach($salesHistory as $index=>$day): $coords=explode(',',$chartPoints[$index]); ?><circle class="vendor-chart-point" cx="<?= e($coords[0]) ?>" cy="<?= e($coords[1]) ?>" r="2.5"/><?php endforeach; ?>
              </svg></div>
            <div class="vendor-chart-labels"><?php foreach($salesHistory as $day): ?><span><?= e($day['label']) ?></span><?php endforeach; ?></div>
          </article>
          <article class="vendor-panel vendor-wallet-panel" id="wallet">
            <div class="vendor-panel-heading"><div><h2>Tu balance</h2><p>Resumen de pagos</p></div><i class="bi bi-wallet2 vendor-wallet-heading-icon"></i></div>
            <span class="vendor-wallet-label">Disponible</span><strong class="vendor-wallet-total"><?= money($stats['available_balance']) ?></strong>
            <div class="vendor-wallet-row"><span>Pendiente</span><strong><?= money($stats['pending_balance']) ?></strong></div>
            <div class="vendor-wallet-row"><span>Ganancias totales</span><strong><?= money($stats['lifetime_earned']) ?></strong></div>
            <a href="#wallet" class="vendor-wallet-link">Ver movimientos <i class="bi bi-arrow-right"></i></a>
          </article>
        </section>
      </div>

      <aside class="vendor-dashboard-aside">
        <article class="vendor-panel vendor-orders-panel" id="pedidos">
          <div class="vendor-panel-heading"><div><h2>Pedidos recientes</h2><p>Actividad de tu tienda</p></div><a href="<?= e(url('/vendor/orders')) ?>" class="vendor-text-link">Ver todos</a></div>
          <div class="vendor-order-list">
            <?php foreach($orders as $order): $statusClass=in_array($order['vendor_order_status'],['completed','delivered'],true)?'order-done':(in_array($order['vendor_order_status'],['cancelled','rejected','returned','refunded'],true)?'order-failed':'order-progress'); ?>
              <div class="vendor-order-row"><div class="vendor-order-copy"><strong>#<?= e($order['order_number']) ?></strong><span><?= e($order['full_name']) ?></span><small><?= e($order['product_name']) ?> · <?= (int)$order['quantity'] ?> ud.</small></div><div class="vendor-order-side"><strong><?= money($order['line_total']) ?></strong><span class="vendor-order-status <?= e($statusClass) ?>"><?= e($statusLabels[$order['vendor_order_status']]??ucfirst($order['vendor_order_status'])) ?></span><small><?= e(date('d/m/Y H:i',strtotime($order['placed_at']))) ?></small></div></div>
            <?php endforeach; ?>
            <?php if(!$orders): ?><div class="vendor-empty-orders"><i class="bi bi-receipt"></i><span>Los pedidos de tus productos aparecerán aquí.</span></div><?php endif; ?>
          </div>
          <a href="<?= e(url('/vendor/orders')) ?>" class="vendor-orders-footer">Gestionar pedidos <i class="bi bi-arrow-right"></i></a>
        </article>

        <article class="vendor-panel vendor-store-panel">
          <div class="vendor-panel-heading"><div><h2>Vista de tu tienda</h2><p>Así ven tu catálogo tus clientes</p></div><a href="<?= e(url('/')) ?>" class="vendor-text-link">Vista previa <i class="bi bi-box-arrow-up-right"></i></a></div>
          <div class="vendor-store-preview">
            <div class="vendor-store-preview-bar"><strong><?= e($vendor['business_name']) ?></strong><span><i class="bi bi-search"></i><i class="bi bi-bag"></i></span></div>
            <div class="vendor-store-preview-hero"><span>Descubre nuestra selección</span><small>Productos elegidos para ti</small><span class="preview-button">Ver productos</span></div>
            <div class="vendor-preview-products"><?php foreach(array_slice($products,0,3) as $product): ?><span><?php if(!empty($product['image_path'])): ?><img src="<?= e(url('/uploads/products/'.$product['image_path'])) ?>" alt=""><?php else: ?><i class="bi bi-image"></i><?php endif; ?></span><?php endforeach; ?><?php if(!$products): ?><span><i class="bi bi-box-seam"></i></span><?php endif; ?></div>
          </div>
        </article>

        <article class="vendor-panel vendor-shortcuts">
          <h2>Accesos rápidos</h2>
          <a href="<?= e(url('/vendor/products/create')) ?>"><i class="bi bi-plus-square"></i><span>Nuevo producto</span></a>
          <a href="<?= e(url('/vendor/products')) ?>"><i class="bi bi-boxes"></i><span>Mi inventario</span></a>
          <a href="#wallet"><i class="bi bi-wallet2"></i><span>Balance</span></a>
        </article>
      </aside>
    </section>
    <footer class="vendor-footer"><span>Business Hub <span class="vendor-footer-dot">·</span> Panel de vendedor</span><span><i class="bi bi-shield-check"></i> Tu tienda está protegida</span></footer>
  </main>
</div>
