<svg viewBox="0 0 160 230" aria-hidden="true" focusable="false">
  <?php if ($roof === 0): ?>
    <path class="trim" d="M6 34h148v14H6z"/><path class="trim" d="M16 48h8v10h-8zM46 48h8v10h-8zM76 48h8v10h-8zM106 48h8v10h-8zM136 48h8v10h-8z"/>
  <?php elseif ($roof === 1): ?>
    <path class="roof" d="M2 60 80 8l78 52z"/><circle class="glass" cx="80" cy="42" r="9"/>
  <?php else: ?>
    <path class="roof" d="M10 60 24 18h112l14 42z"/><path class="trim" d="M64 58V34l16-12 16 12v24z"/><path class="glass" d="M71 58V38h18v20z"/>
  <?php endif ?>
  <path class="wall" d="<?= $roof === 0 ? 'M12 48h136v182H12z' : 'M12 60h136v170H12z' ?>"/>
  <?php if ($roof === 0): ?><path class="trim" d="M12 48h136v5H12z"/><?php endif ?>
  <path class="trim" d="M26 76h30v44H26zM104 76h30v44h-30zM65 76h30v44H65zM26 144h44v46H26z"/>
  <path class="glass" d="M30 80h22v36H30zM108 80h22v36h-22zM69 80h22v36H69zM30 148h36v38H30z"/>
  <path class="bar" d="M30 97h22v2H30zM69 97h22v2H69zM108 97h22v2h-22zM47 148h2v38h-2z"/>
  <path class="trim" d="M88 136h44v84H88z"/>
  <path class="inside" d="M93 141h34v79H93z"/>
  <path class="door" d="M93 141h34v79H93z"/>
  <path class="step" d="M80 220h60v10H80z"/>
</svg>
