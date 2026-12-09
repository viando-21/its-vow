@extends('layouts.shop')

@section('title', $product->name . " | It's Vow")
@section('meta_description', Str::limit(strip_tags($product->description), 150))

@section('content')
<div class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('shop.index') }}" class="text-decoration-none text-muted">Katalog</a></li>
                <li class="breadcrumb-item"><a href="{{ route('shop.index', ['category' => $product->category->slug]) }}" class="text-decoration-none text-muted">{{ $product->category->name }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <div class="sticky-lg-top" style="top: 84px;">
                <div class="surface-card p-2 mb-3 overflow-hidden">
                    <img id="mainProductImage" src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" width="480" height="600" fetchpriority="high" class="img-fluid w-100" style="aspect-ratio: 4 / 5; max-height: 540px; object-fit: contain; background: var(--iv-surface); border-radius: 6px;">
                </div>

                @if($product->images->count() > 1)
                    <div class="d-flex gap-2 overflow-auto pb-2">
                        @foreach($product->images as $img)
                            <button type="button"
                                    class="border rounded p-1 bg-white js-product-thumb"
                                    style="width: 72px; height: 72px; flex-shrink: 0;"
                                    aria-label="Lihat foto {{ $loop->iteration }} {{ $product->name }}"
                                    data-image-url="{{ $img->url }}">
                                <img src="{{ $img->url }}" alt="" width="64" height="64" class="img-fluid h-100 w-100 rounded" style="object-fit: cover;">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            <div class="surface-card p-4">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge badge-vow-sage text-uppercase">{{ $product->category->name }}</span>
                    @if($product->is_new_arrival)
                        <span class="badge badge-vow-pink">Baru</span>
                    @endif
                    @if($product->is_best_seller)
                        <span class="badge bg-light text-dark border">Best Seller</span>
                    @endif
                </div>

                <h1 class="h2 fw-extrabold mb-1">{{ $product->name }}</h1>
                <div class="small text-muted mb-3">Kode Produk: <span class="fw-bold font-monospace">{{ $product->code }}</span></div>

                <div class="mb-4 p-3 rounded border" style="background-color: var(--iv-cream);">
                    <div class="d-flex align-items-baseline gap-2">
                        <span id="displayedPrice" class="fs-3 fw-bold" style="color: var(--iv-teal);">
                            Rp {{ number_format($product->base_price, 0, ',', '.') }}
                        </span>
                        <span class="small text-muted">/ pcs</span>
                    </div>
                </div>

                <form action="{{ route('cart.add') }}" method="POST" id="addToCartForm">
                    @csrf
                    <input type="hidden" name="variant_id" id="selectedVariantId" value="">

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small fw-bold mb-2">
                            <span>1. Pilih Ukuran</span>
                            <span id="selectedSizeLabel" class="text-muted fw-normal">Belum dipilih</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2" id="sizeOptionsContainer"></div>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between small fw-bold mb-2">
                            <span>2. Pilih Warna</span>
                            <span id="selectedColorLabel" class="text-muted fw-normal">Belum dipilih</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2" id="colorOptionsContainer"></div>
                    </div>

                    <div class="p-3 mb-4 rounded border" id="stockStatusBox" style="background-color: var(--iv-surface);">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="small text-muted">SKU: <span id="skuLabel" class="fw-bold font-monospace">-</span></div>
                                <div id="stockBadgeMessage" class="small fw-semibold text-secondary mt-1">
                                    Silakan pilih ukuran dan warna untuk melihat ketersediaan stok.
                                </div>
                            </div>
                            <div id="stockQuantityIndicator" class="text-end"></div>
                        </div>
                    </div>

                    <div class="row g-3 align-items-end mb-4">
                        <div class="col-sm-4 col-5">
                            <label for="quantityInput" class="form-label fw-bold small">Jumlah (pcs)</label>
                            <div class="input-group">
                                <button class="btn btn-outline-secondary" type="button" id="qtyMinusBtn" aria-label="Kurangi jumlah">-</button>
                                <input type="number" name="quantity" id="quantityInput" class="form-control text-center fw-bold" value="1" min="1" max="99" readonly>
                                <button class="btn btn-outline-secondary" type="button" id="qtyPlusBtn" aria-label="Tambah jumlah">+</button>
                            </div>
                        </div>
                        <div class="col-sm-8 col-7">
                            <button type="submit" id="addToCartBtn" class="btn btn-primary-vow w-100" disabled>
                                <i class="bi bi-bag-plus" aria-hidden="true"></i>
                                <span id="addToCartLabel">Tambah ke Keranjang</span>
                            </button>
                        </div>
                    </div>
                </form>

                <div class="accordion accordion-flush border-top" id="productDetailsAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button px-0 fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#descCollapse" aria-expanded="true">
                                Deskripsi & Detail Produk
                            </button>
                        </h2>
                        <div id="descCollapse" class="accordion-collapse collapse show" data-bs-parent="#productDetailsAccordion">
                            <div class="accordion-body px-0 text-muted small">
                                {!! nl2br(e($product->description)) !!}
                            </div>
                        </div>
                    </div>

                    @if($product->material_care)
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed px-0 fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#careCollapse" aria-expanded="false">
                                    Informasi Bahan & Perawatan
                                </button>
                            </h2>
                            <div id="careCollapse" class="accordion-collapse collapse" data-bs-parent="#productDetailsAccordion">
                                <div class="accordion-body px-0 text-muted small">
                                    {!! nl2br(e($product->material_care)) !!}
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($relatedProducts->count() > 0)
        <section class="mt-5 pt-4 border-top">
            <h2 class="h4 fw-bold mb-4">Produk Serupa Lainnya</h2>
            <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-md-4">
                @foreach($relatedProducts as $rel)
                    <div class="col">
                        <article class="product-card">
                            <div class="product-card-img-wrapper">
                                <a href="{{ route('shop.show', $rel->slug) }}">
                                    <img src="{{ $rel->primary_image_url }}" alt="{{ $rel->name }}" width="480" height="600" loading="lazy" class="product-card-img">
                                </a>
                            </div>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <div class="text-muted small mb-1">{{ $rel->category->name }}</div>
                                <h3 class="h6 fw-bold mb-2">
                                    <a href="{{ route('shop.show', $rel->slug) }}" class="text-dark text-decoration-none">
                                        {{ $rel->name }}
                                    </a>
                                </h3>
                                <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between">
                                    <div class="fw-bold" style="color: var(--iv-teal);">
                                        Rp {{ number_format($rel->base_price, 0, ',', '.') }}
                                    </div>
                                    <a href="{{ route('shop.show', $rel->slug) }}" class="btn btn-sm btn-outline-vow">
                                        Detail
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
(() => {
    const mainProductImage = document.getElementById('mainProductImage');
    document.querySelectorAll('.js-product-thumb').forEach(btn => {
        btn.addEventListener('click', () => {
            if (mainProductImage && btn.dataset.imageUrl) {
                mainProductImage.src = btn.dataset.imageUrl;
            }
        });
    });

    const variants = @json($variantsData);
    let selectedSize = null;
    let selectedColor = null;

    const sizeContainer = document.getElementById('sizeOptionsContainer');
    const colorContainer = document.getElementById('colorOptionsContainer');
    const sizeLabel = document.getElementById('selectedSizeLabel');
    const colorLabel = document.getElementById('selectedColorLabel');
    const skuLabel = document.getElementById('skuLabel');
    const stockBadgeMessage = document.getElementById('stockBadgeMessage');
    const stockQtyIndicator = document.getElementById('stockQuantityIndicator');
    const addToCartBtn = document.getElementById('addToCartBtn');
    const addToCartLabel = document.getElementById('addToCartLabel');
    const variantIdInput = document.getElementById('selectedVariantId');
    const displayedPrice = document.getElementById('displayedPrice');
    const quantityInput = document.getElementById('quantityInput');
    const qtyMinusBtn = document.getElementById('qtyMinusBtn');
    const qtyPlusBtn = document.getElementById('qtyPlusBtn');

    const addToCartForm = document.getElementById('addToCartForm');
    if (!sizeContainer || !colorContainer || !addToCartBtn || !variantIdInput) {
        return;
    }

    const uniqueSizes = [...new Set(variants.map(v => v.size))];
    const uniqueColors = [...new Set(variants.map(v => v.color))];

    function sizeHasStock(size) {
        return variants.some(v => v.size === size && v.available_stock > 0);
    }

    function colorHasStock(color) {
        if (selectedSize) {
            const match = variants.find(v => v.size === selectedSize && v.color === color);
            return match ? match.available_stock > 0 : false;
        }
        return variants.some(v => v.color === color && v.available_stock > 0);
    }

    function renderSizeButtons() {
        sizeContainer.innerHTML = '';
        uniqueSizes.forEach(size => {
            const inStock = sizeHasStock(size);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'variant-chip' + (selectedSize === size ? ' active' : '') + (!inStock ? ' is-unavailable' : '');
            btn.textContent = inStock ? size : `${size} (Stok Habis)`;
            btn.disabled = !inStock;
            btn.onclick = () => selectSize(size);
            sizeContainer.appendChild(btn);
        });
    }

    function safeHexColor(val) {
        return /^#[0-9a-fA-F]{3,8}$/.test(String(val || '').trim()) ? String(val).trim() : '#DDDDDD';
    }

    function renderColorButtons() {
        colorContainer.innerHTML = '';
        uniqueColors.forEach(color => {
            const variantObj = variants.find(v => v.color === color);
            const colorCode = safeHexColor(variantObj ? variantObj.color_code : null);
            const inStock = colorHasStock(color);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'variant-chip' + (selectedColor === color ? ' active' : '') + (!inStock ? ' is-unavailable' : '');
            btn.disabled = !inStock;

            const dot = document.createElement('span');
            dot.className = 'color-swatch-dot';
            dot.style.backgroundColor = colorCode;

            const label = document.createElement('span');
            label.textContent = inStock ? color : `${color} (Habis)`;

            btn.appendChild(dot);
            btn.appendChild(label);
            btn.onclick = () => selectColor(color);
            colorContainer.appendChild(btn);
        });
    }

    function selectSize(size) {
        selectedSize = size;
        sizeLabel.textContent = size;
        if (selectedColor && !colorHasStock(selectedColor)) {
            const availableForSize = variants.find(v => v.size === size && v.available_stock > 0);
            selectedColor = availableForSize ? availableForSize.color : null;
            colorLabel.textContent = selectedColor || 'Belum dipilih';
        }
        renderSizeButtons();
        renderColorButtons();
        updateVariantMatch();
    }

    function selectColor(color) {
        selectedColor = color;
        colorLabel.textContent = color;
        renderColorButtons();
        updateVariantMatch();
    }

    function updateVariantMatch() {
        if (!selectedSize || !selectedColor) {
            variantIdInput.value = '';
            addToCartBtn.disabled = true;
            if (variants.every(v => v.available_stock <= 0)) {
                skuLabel.textContent = '-';
                stockBadgeMessage.innerHTML = '<span class="text-danger">Semua varian produk ini sedang Stok Habis.</span>';
                stockQtyIndicator.innerHTML = '<span class="badge bg-danger">Stok Habis</span>';
                addToCartLabel.textContent = 'Stok Habis';
            }
            return;
        }

        const match = variants.find(v => v.size === selectedSize && v.color === selectedColor);

        if (match && match.available_stock > 0) {
            variantIdInput.value = match.id;
            skuLabel.textContent = match.sku;
            displayedPrice.textContent = match.price_formatted;
            stockBadgeMessage.innerHTML = '<span class="text-success">Stok tersedia dan siap dipesan</span>';
            stockQtyIndicator.innerHTML = `<span class="badge bg-success">${match.available_stock} pcs</span>`;
            addToCartBtn.disabled = false;
            addToCartLabel.textContent = 'Tambah ke Keranjang';
            quantityInput.max = match.available_stock;
            if (parseInt(quantityInput.value, 10) > match.available_stock) {
                quantityInput.value = match.available_stock;
            }
        } else {
            variantIdInput.value = '';
            skuLabel.textContent = match ? match.sku : 'Tidak Tersedia';
            stockBadgeMessage.innerHTML = '<span class="text-danger">Varian ini berstatus Stok Habis dan tidak dapat dipilih.</span>';
            stockQtyIndicator.innerHTML = '<span class="badge bg-danger">Stok Habis</span>';
            addToCartBtn.disabled = true;
            addToCartLabel.textContent = 'Stok Habis';
        }
    }

    const firstAvailable = variants.find(v => v.available_stock > 0);
    if (firstAvailable) {
        selectedSize = firstAvailable.size;
        selectedColor = firstAvailable.color;
        sizeLabel.textContent = selectedSize;
        colorLabel.textContent = selectedColor;
    }

    renderSizeButtons();
    renderColorButtons();
    updateVariantMatch();

    qtyMinusBtn?.addEventListener('click', () => {
        if (!quantityInput) return;
        const val = parseInt(quantityInput.value, 10) || 1;
        if (val > 1) quantityInput.value = val - 1;
    });

    qtyPlusBtn?.addEventListener('click', () => {
        if (!quantityInput) return;
        const val = parseInt(quantityInput.value, 10) || 1;
        const max = parseInt(quantityInput.max, 10) || 99;
        if (val < max) quantityInput.value = val + 1;
    });

    addToCartForm?.addEventListener('submit', () => {
        if (!variantIdInput.value) return;
        addToCartBtn.disabled = true;
        if (addToCartLabel) addToCartLabel.textContent = 'Menambahkan...';
    });
})();
</script>
@endpush
