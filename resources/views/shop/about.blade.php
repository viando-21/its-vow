@extends('layouts.shop')

@section('title', "Tentang Kami | It's Vow Kids Apparel")

@section('content')
<div class="py-5 border-bottom bg-white">
    <div class="container py-2">
        <p class="small text-uppercase fw-semibold mb-2" style="color: var(--iv-teal); letter-spacing: 0.08em;">Cerita Kami</p>
        <h1 class="h2 fw-bold mb-2">Little Looks, Big Love.</h1>
        <p class="text-muted mb-0" style="max-width: 60ch;">
            Setiap anak berhak mengenakan pakaian yang sejuk, bebas iritasi, dan nyaman dipakai sepanjang hari.
        </p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5 align-items-center mb-5">
        <div class="col-lg-6">
            <h3 class="fw-bold mb-3">Filosofi & Identitas It's Vow</h3>
            <p class="text-muted">
                Berlokasi di Bakungan, Wedomartani, Ngemplak, Sleman, Yogyakarta, <strong>Its Vow</strong> berakar dari janji (<em>vow</em>) tulus seorang ibu untuk menghadirkan pakaian anak yang mengutamakan kenyamanan di iklim tropis Indonesia tanpa mengorbankan estetika modern.
            </p>
            <p class="text-muted">
                Kami percaya masa kanak-kanak adalah masa penuh eksplorasi dan keceriaan. Oleh karena itu, seluruh pola pakaian kami dirancang dengan potongan longgar ergonomis, kancing alami ramah lingkungan, serta warna-warna bumi (<em>earth tones</em>) yang hangat dan menenangkan.
            </p>
            <div class="p-3 rounded-4 border bg-white mt-4 d-flex align-items-center gap-3">
                <i class="bi bi-quote fs-1 text-muted"></i>
                <div class="fst-italic small text-muted">
                    "Bukan sekadar pakaian, tetapi wujud cinta dalam setiap jahitan yang menemani langkah kecil mereka bertumbuh."
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="p-4 surface-card">
                <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-gem text-success"></i> Standar Kualitas Material
                </h5>
                <ul class="list-unstyled d-flex flex-column gap-3 mb-0">
                    <li class="d-flex align-items-start gap-3">
                        <div class="rounded-circle p-2 bg-light text-success d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-check2-circle fs-5"></i>
                        </div>
                        <div>
                            <div class="fw-bold small">French Linen & Katun Bambu</div>
                            <div class="text-muted small">Serat alami dengan sirkulasi udara optimal yang mencegah biang keringat.</div>
                        </div>
                    </li>
                    <li class="d-flex align-items-start gap-3">
                        <div class="rounded-circle p-2 bg-light text-success d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-check2-circle fs-5"></i>
                        </div>
                        <div>
                            <div class="fw-bold small">Pewarna Ramah Lingkungan</div>
                            <div class="text-muted small">Bebas dari formalin, klorin, dan logam berat yang berpotensi memicu alergi.</div>
                        </div>
                    </li>
                    <li class="d-flex align-items-start gap-3">
                        <div class="rounded-circle p-2 bg-light text-success d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-check2-circle fs-5"></i>
                        </div>
                        <div>
                            <div class="fw-bold small">Jahitan Halus Double Stitch</div>
                            <div class="text-muted small">Kuat untuk aktivitas bermain tinggi dan tetap rapi meski dicuci berkali-kali.</div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
