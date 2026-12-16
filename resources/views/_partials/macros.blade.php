@php
  $width = $width ?? 'auto';
  $height = $height ?? '40';
  $showText = $showText ?? true;
@endphp

<div class="d-inline-flex align-items-center gap-2 text-start" style="height: {{ is_numeric($height) ? $height.'px' : $height }}; max-height: 48px;">
  <svg width="38" height="38" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="flex-shrink-0">
    <defs>
      <linearGradient id="zanaGrad1" x1="0%" y1="0%" x2="100%" y2="100%">
        <stop offset="0%" stop-color="#666cff" />
        <stop offset="50%" stop-color="#7367f0" />
        <stop offset="100%" stop-color="#28c76f" />
      </linearGradient>
      <linearGradient id="zanaGrad2" x1="100%" y1="0%" x2="0%" y2="100%">
        <stop offset="0%" stop-color="#7367f0" />
        <stop offset="100%" stop-color="#666cff" />
      </linearGradient>
    </defs>
    <!-- Dark Glow Container -->
    <rect width="40" height="40" rx="10" fill="url(#zanaGrad1)" />
    <!-- Stylized Z Ribbon -->
    <path d="M10 12C10 10.8954 10.8954 10 12 10H28C29.1046 10 29.75 11.25 29.1 12.1L16.2 28.5H28C29.1046 28 29.1046 30 28 30H12C10.8954 30 10.25 28.75 10.9 27.9L23.8 11.5H12C10.8954 11.5 10 10.8954 10 12Z" fill="#FFFFFF" />
    <circle cx="30" cy="10" r="3.5" fill="#28c76f" />
  </svg>
  @if($showText)
  <span class="d-flex align-items-center fw-bolder fs-4 text-heading" style="font-family: 'Public Sans', sans-serif; letter-spacing: -0.5px; line-height: 1;">
    ZANA <span class="badge bg-label-primary ms-1 px-2 py-1 fs-6 rounded-pill text-uppercase">CRM</span>
  </span>
  @endif
</div>

