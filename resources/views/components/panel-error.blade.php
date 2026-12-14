@props(['mensaje'])
<div class="bg-error-container text-on-error-container border border-error rounded-lg p-5 flex gap-3 items-start">
  <x-icono n="circle-alert" c="w-6 h-6" />
  <div>
    <p class="font-label text-label-lg">No se pudo consultar GCI</p>
    <p class="font-body text-body-sm mt-1">{{ $mensaje }}</p>
  </div>
</div>
