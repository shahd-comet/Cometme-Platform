{{-- Card layout shared by the installed-camera edit and details pages (same look as the energy holder edit page) --}}
<style>
    .emx-form label { display: block; margin-top: 0; margin-bottom: .35rem; font-weight: 500; }
    .emx-form .form-text { font-size: .78rem; }
    .emx-title { display: flex; align-items: center; gap: .6rem; margin-bottom: 1rem; }
    .emx-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: .5rem; }
    .emx-actions { position: sticky; bottom: 0; z-index: 5; }
    .emx-added { border-left: 4px solid #71dd37; }
    .emx-table th { font-size: .75rem; text-transform: uppercase; color: #8592a3; font-weight: 600; white-space: nowrap; }
    .emx-photo { position: relative; }
    .emx-photo img { width: 100%; height: 120px; object-fit: cover; border-radius: .375rem; }
    .emx-photo .deleteCommunityCameraPhoto { position: absolute; top: .35rem; right: .35rem; }
    .emx-field small { display: block; color: #8592a3; font-size: .75rem; }
    .emx-field div { font-weight: 500; }
    .emx-stat { text-align: center; }
    .emx-stat .emx-stat-value { font-size: 1.5rem; font-weight: 600; line-height: 1.2; }
    .emx-stat small { color: #8592a3; }
</style>
