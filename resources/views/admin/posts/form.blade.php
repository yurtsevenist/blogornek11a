@extends('admin.layouts.master')

@section('title', $post->exists ? 'Yazıyı düzenle' : 'Yeni yazı')

@section('head')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-lite.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css">
<link rel="stylesheet" href="{{ asset('admintema/css/adminlte-select2.min.css') }}">
<style>
    .note-editor.note-frame.fullscreen,
    .note-editor.note-airframe.fullscreen {
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        height: 100dvh !important;
        max-height: none;
        margin: 0;
        border-radius: 0;
        background: #fff;
        z-index: 2000 !important;
        display: flex;
        flex-direction: column;
    }

    .note-editor.fullscreen .note-editing-area {
        flex: 1 1 auto;
        min-height: 0;
    }

    .note-editor.fullscreen .note-editing-area .note-editable,
    .note-editor.fullscreen .note-editing-area .note-codable {
        height: 100% !important;
        max-height: none !important;
    }

    .summernote-context-menu {
        position: fixed;
        z-index: 3000;
        display: none;
        width: 230px;
        padding: .5rem;
        border: 1px solid #dee2e6;
        border-radius: .5rem;
        background: #fff;
        box-shadow: 0 .5rem 1.25rem rgba(0, 0, 0, .18);
    }

    .summernote-context-menu.is-open {
        display: block;
    }

    .summernote-context-menu .context-menu-label {
        display: block;
        margin: .35rem .25rem .2rem;
        color: #6c757d;
        font-size: .75rem;
        font-weight: 600;
    }

    .summernote-context-menu .context-menu-tools {
        display: flex;
        gap: .25rem;
    }

    .summernote-context-menu .context-menu-tools .btn {
        flex: 1;
    }

    .summernote-context-menu hr {
        margin: .5rem 0;
    }

    .cover-crop-stage {
        height: min(60vh, 560px);
        background: #212529;
    }

    .cover-crop-stage img {
        display: block;
        max-width: 100%;
    }

    .cover-dropzone {
        display: flex;
        min-height: 150px;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
        border: 2px dashed #adb5bd;
        border-radius: .5rem;
        background: #f8f9fa;
        color: #495057;
        text-align: center;
        cursor: pointer;
        transition: border-color .15s ease, background-color .15s ease;
    }

    .cover-dropzone:hover,
    .cover-dropzone.is-dragging,
    .cover-dropzone:focus-visible {
        border-color: #0d6efd;
        background: #eef5ff;
        outline: none;
    }

    .cover-dropzone-icon {
        color: #0d6efd;
        font-size: 2rem;
        line-height: 1;
    }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid">
        <h1 class="fs-3 mb-1">{{ $post->exists ? 'Yazıyı düzenle' : 'Yeni blog yazısı' }}</h1>
        <p class="text-secondary mb-0">İçeriği doldurup taslak olarak kaydedebilir veya yayınlayabilirsin.</p>
    </div></div>
    <div class="app-content"><div class="container-fluid">
        @if ($errors->any())
            <div class="alert alert-danger"><strong>Formda düzeltmeniz gereken alanlar var:</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form id="postEditForm" method="POST" enctype="multipart/form-data" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}">
            @csrf
            <input type="hidden" name="upload_token" value="{{ $uploadToken }}">
            @if ($post->exists) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-12 col-xl-8">
                    <div class="card"><div class="card-body">
                        <div class="mb-3"><label for="title" class="form-label">Başlık <span class="text-danger">*</span></label><input id="title" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $post->title) }}" maxlength="255" required>@error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="mb-3"><label for="body" class="form-label">İçerik <span class="text-danger">*</span></label><textarea id="body" name="body" required>{{ old('body', $post->body) }}</textarea><div class="form-text">Editör düğmesiyle yüklenen veya HTML’den yapıştırılan görseller WebP’ye dönüştürülüp yazı görselleri tablosuna kaydedilir.</div></div>
                        <div class="mb-3"><label for="excerpt" class="form-label">Kısa özet</label><textarea id="excerpt" name="excerpt" class="form-control" rows="3" maxlength="5000">{{ old('excerpt', $post->excerpt) }}</textarea></div>
                    </div></div>
                    <div class="card"><div class="card-header"><h2 class="card-title fw-semibold">Arama motoru bilgileri</h2></div><div class="card-body">
                        <div class="mb-3"><label for="meta_title" class="form-label">Meta başlık</label><input id="meta_title" name="meta_title" class="form-control" maxlength="255" value="{{ old('meta_title', $post->meta_title) }}"></div>
                        <div><label for="meta_description" class="form-label">Meta açıklama</label><textarea id="meta_description" name="meta_description" class="form-control" rows="3" maxlength="5000">{{ old('meta_description', $post->meta_description) }}</textarea></div>
                    </div></div>
                </div>
                <div class="col-12 col-xl-4">
                    <div class="card"><div class="card-header"><h2 class="card-title fw-semibold">Yayın ayarları</h2></div><div class="card-body">
                        <div class="form-check form-switch mb-3"><input type="checkbox" class="form-check-input" id="is_published" name="is_published" value="1" @checked(old('is_published', $post->is_published))><label class="form-check-label" for="is_published">Yayında</label></div>
                        <div class="form-check form-switch mb-3"><input type="checkbox" class="form-check-input" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $post->is_featured))><label class="form-check-label" for="is_featured">Öne çıkar</label></div>
                        <div class="mb-3"><label for="published_at" class="form-label">Yayın tarihi</label><input type="datetime-local" id="published_at" name="published_at" class="form-control" value="{{ old('published_at', $post->published_at ? $post->published_at->format('Y-m-d\TH:i') : '') }}"></div>
                        <div class="mb-3">
                            <label for="category_ids" class="form-label">Kategoriler</label>
                            @php($selectedCategories = old('category_ids', $post->categories->modelKeys()))
                            <select id="category_ids" name="category_ids[]" class="form-select select2" multiple data-placeholder="Kategori ara veya yeni kategori yaz">
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(in_array($category->id, $selectedCategories))>{{ $category->name }}</option>
                                @endforeach
                                @foreach ($selectedCategories as $selectedCategory)
                                    @if (is_string($selectedCategory) && \Illuminate\Support\Str::startsWith($selectedCategory, 'new:'))
                                        <option value="{{ $selectedCategory }}" selected>{{ \Illuminate\Support\Str::after($selectedCategory, 'new:') }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <div class="form-text">Yeni kategori adı yazıp Enter’a basarak kategori ekleyebilirsin.</div>
                        </div>
                        <div class="mb-3"><label for="author_name" class="form-label">Yazar adı</label><input id="author_name" name="author_name" class="form-control" maxlength="255" value="{{ old('author_name', $post->author_name ?? auth()->user()->name) }}"></div>
                        <div class="mb-3"><label for="read_time" class="form-label">Okuma süresi (dakika)</label><input type="number" id="read_time" name="read_time" min="1" max="65535" class="form-control" value="{{ old('read_time', $post->read_time) }}"></div>
                        <div>
                            <label for="cover_image" class="form-label">Kapak görseli</label>
                            @if ($post->cover_image)
                                <div class="mb-2"><img id="coverPreview" src="{{ \Illuminate\Support\Str::startsWith($post->cover_image, 'posts/covers/') ? \Illuminate\Support\Facades\Storage::disk('public')->url($post->cover_image) : asset($post->cover_image) }}" alt="Kapak görseli önizlemesi" class="img-fluid rounded" style="max-height: 180px"></div>
                            @else
                                <div class="mb-2 d-none" id="coverPreviewWrap"><img id="coverPreview" src="" alt="Kapak görseli önizlemesi" class="img-fluid rounded" style="max-height: 180px"></div>
                            @endif
                            <input type="file" id="cover_image" name="cover_image" class="visually-hidden @error('cover_image') is-invalid @enderror" accept="image/jpeg,image/png,image/gif,image/webp">
                            <label for="cover_image" id="coverDropzone" class="cover-dropzone" tabindex="0" role="button" aria-describedby="coverHelp">
                                <i class="bi bi-cloud-arrow-up cover-dropzone-icon" aria-hidden="true"></i>
                                <span class="fw-semibold mt-2">Görseli buraya sürükleyip bırakın</span>
                                <span class="small mt-1">veya dosya seçmek için tıklayın</span>
                            </label>
                            <div id="coverHelp" class="form-text">JPG, PNG, GIF veya WebP; en fazla 5 MB. Kırpılan görsel WebP olarak kaydedilir. Yeni dosya seçmezsen mevcut görsel korunur.</div>
                            @error('cover_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div></div>
                    <div class="d-flex gap-2">
                        @if ($post->exists)
                            <a href="{{ route('admin.posts.preview', $post) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary" title="Önizle"><i class="bi bi-eye"></i></a>
                        @endif
                        <button type="submit" class="btn btn-primary flex-grow-1">{{ $post->exists ? 'Değişiklikleri kaydet' : 'Yazıyı oluştur' }}</button>
                        <a href="{{ route('admin.posts.index') }}" class="btn btn-outline-secondary">İptal</a>
                    </div>
                </div>
            </div>
            <div class="modal fade" id="coverCropModal" tabindex="-1" aria-labelledby="coverCropTitle" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header"><h2 class="modal-title fs-5" id="coverCropTitle">Kapak görselini kırp</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button></div>
                        <div class="modal-body p-0"><div class="cover-crop-stage"><img id="coverCropImage" src="" alt="Kırpılacak kapak görseli"></div></div>
                        <div class="modal-footer justify-content-between">
                            <div class="btn-group" role="group" aria-label="Görsel düzenleme araçları">
                                <button type="button" class="btn btn-outline-secondary" id="cropZoomOut" title="Uzaklaştır"><i class="bi bi-zoom-out"></i></button>
                                <button type="button" class="btn btn-outline-secondary" id="cropZoomIn" title="Yakınlaştır"><i class="bi bi-zoom-in"></i></button>
                                <button type="button" class="btn btn-outline-secondary" id="cropRotateLeft" title="Sola döndür"><i class="bi bi-arrow-counterclockwise"></i></button>
                                <button type="button" class="btn btn-outline-secondary" id="cropRotateRight" title="Sağa döndür"><i class="bi bi-arrow-clockwise"></i></button>
                            </div>
                            <div><span class="text-secondary small me-3">Kapak oranı 16:9</span><button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Vazgeç</button><button type="button" class="btn btn-primary" id="applyCoverCrop">Kırp ve kullan</button></div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div></div>
</main>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-lite.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
<script>
    $(function () {
        let pendingEditorUploads = 0;

        $('#category_ids').select2({
            width: '100%',
            placeholder: 'Kategori ara veya yeni kategori yaz',
            closeOnSelect: false,
            tags: true,
            createTag: function (params) {
                const term = $.trim(params.term);
                if (!term) return null;

                const exists = $('#category_ids option').toArray().some(function (option) {
                    return option.text.toLocaleLowerCase('tr-TR') === term.toLocaleLowerCase('tr-TR');
                });
                if (exists) return null;

                return { id: 'new:' + term, text: term, newTag: true };
            },
            language: {
                noResults: function () { return 'Kategori bulunamadı'; },
                searching: function () { return 'Aranıyor...'; }
            }
        });

        function escapeEditorText(value) {
            return $('<div>').text(value).html();
        }

        function formatPlainTextPaste(text) {
            const blocks = text.replace(/\r\n?/g, '\n').trim().split(/\n\s*\n/).filter(Boolean);

            return blocks.map(function (block) {
                const lines = block.split('\n').map(function (line) { return line.trim(); }).filter(Boolean);
                const bulletPattern = /^(?:[-*•])\s+/;
                const numberPattern = /^\d+[.)]\s+/;

                if (lines.length && lines.every(function (line) { return bulletPattern.test(line); })) {
                    return '<ul>' + lines.map(function (line) {
                        return '<li>' + escapeEditorText(line.replace(bulletPattern, '')) + '</li>';
                    }).join('') + '</ul>';
                }

                if (lines.length && lines.every(function (line) { return numberPattern.test(line); })) {
                    return '<ol>' + lines.map(function (line) {
                        return '<li>' + escapeEditorText(line.replace(numberPattern, '')) + '</li>';
                    }).join('') + '</ol>';
                }

                const heading = lines[0].match(/^(#{1,3})\s+(.+)$/);
                if (heading) {
                    const level = Math.min(heading[1].length + 1, 4);
                    const title = '<h' + level + '>' + escapeEditorText(heading[2]) + '</h' + level + '>';
                    const rest = lines.slice(1);
                    return title + (rest.length ? '<p>' + rest.map(escapeEditorText).join('<br>') + '</p>' : '');
                }

                return '<p>' + lines.map(escapeEditorText).join('<br>') + '</p>';
            }).join('');
        }

        $('#body').summernote({
            height: 420,
            lang: 'tr-TR',
            placeholder: 'Blog yazınızı buraya yazın...',
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['fontsize', ['fontsize']],
                ['color', ['forecolor']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link', 'picture', 'hr']],
                ['view', ['fullscreen', 'codeview']]
            ],
            callbacks: {
                onImageUpload: function (files) {
                    Array.from(files).forEach(uploadPostImage);
                },
                onPaste: function (event) {
                    const clipboard = event.originalEvent || event;
                    const clipboardData = clipboard.clipboardData;
                    if (!clipboardData) return;

                    const html = clipboardData.getData('text/html');
                    if (html) {
                        pasteHtmlWithImages(html, event);
                        return;
                    }

                    const plainText = clipboardData.getData('text/plain');
                    if (!plainText.trim()) return;

                    event.preventDefault();
                    $('#body').summernote('pasteHTML', formatPlainTextPaste(plainText));
                }
            }
        });

        const editor = document.querySelector('#body').nextElementSibling.querySelector('.note-editable');
        const contextMenu = document.createElement('div');
        contextMenu.className = 'summernote-context-menu';
        contextMenu.setAttribute('role', 'menu');
        contextMenu.setAttribute('aria-label', 'Metin biçimlendirme');
        contextMenu.innerHTML = `
            <span class="context-menu-label">Metin biçimi</span>
            <div class="context-menu-tools">
                <button type="button" class="btn btn-sm btn-light" data-format="bold" title="Kalın"><strong>B</strong></button>
                <button type="button" class="btn btn-sm btn-light" data-format="italic" title="İtalik"><em>I</em></button>
                <button type="button" class="btn btn-sm btn-light" data-format="underline" title="Altı çizili"><u>U</u></button>
                <button type="button" class="btn btn-sm btn-light" data-format="removeFormat" title="Biçimi temizle"><i class="bi bi-eraser"></i></button>
            </div>
            <hr>
            <label class="context-menu-label" for="contextFontSize">Yazı boyutu</label>
            <select id="contextFontSize" class="form-select form-select-sm">
                <option value="12">12 px</option><option value="14">14 px</option><option value="16" selected>16 px</option>
                <option value="18">18 px</option><option value="20">20 px</option><option value="24">24 px</option><option value="32">32 px</option>
            </select>
            <label class="context-menu-label mt-2" for="contextFontColor">Metin rengi</label>
            <input id="contextFontColor" type="color" class="form-control form-control-color w-100" value="#212529" title="Metin rengi">
            <hr>
            <span class="context-menu-label">Paragraf</span>
            <div class="d-grid gap-1">
                <button type="button" class="btn btn-sm btn-light text-start" data-format="formatPara">Normal paragraf</button>
                <button type="button" class="btn btn-sm btn-light text-start" data-format="formatH2">Başlık 2</button>
                <button type="button" class="btn btn-sm btn-light text-start" data-format="formatH3">Başlık 3</button>
                <button type="button" class="btn btn-sm btn-light text-start" data-format="insertUnorderedList">Madde listesi</button>
                <button type="button" class="btn btn-sm btn-light text-start" data-format="insertOrderedList">Numaralı liste</button>
            </div>`;
        document.body.appendChild(contextMenu);

        function closeContextMenu() {
            contextMenu.classList.remove('is-open');
        }

        editor.addEventListener('contextmenu', function (event) {
            event.preventDefault();
            $('#body').summernote('saveRange');
            contextMenu.classList.add('is-open');

            const menuBounds = contextMenu.getBoundingClientRect();
            contextMenu.style.left = Math.max(8, Math.min(event.clientX, window.innerWidth - menuBounds.width - 8)) + 'px';
            contextMenu.style.top = Math.max(8, Math.min(event.clientY, window.innerHeight - menuBounds.height - 8)) + 'px';
        });

        contextMenu.addEventListener('mousedown', function (event) {
            event.preventDefault();
        });

        contextMenu.addEventListener('click', function (event) {
            const button = event.target.closest('[data-format]');
            if (!button) return;

            $('#body').summernote('restoreRange');
            $('#body').summernote(button.dataset.format);
            closeContextMenu();
        });

        contextMenu.querySelector('#contextFontSize').addEventListener('change', function (event) {
            $('#body').summernote('restoreRange');
            $('#body').summernote('fontSize', Number(event.target.value));
            closeContextMenu();
        });

        contextMenu.querySelector('#contextFontColor').addEventListener('input', function (event) {
            $('#body').summernote('restoreRange');
            $('#body').summernote('foreColor', event.target.value);
        });

        contextMenu.querySelector('#contextFontColor').addEventListener('change', closeContextMenu);
        document.addEventListener('click', function (event) {
            if (!contextMenu.contains(event.target)) closeContextMenu();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeContextMenu();
        });
        window.addEventListener('scroll', closeContextMenu, true);

        function uploadPostImage(file) {
            pendingEditorUploads++;

            uploadEditorFile(file)
                .then(function (result) {
                    $('#body').summernote('insertImage', result.url, function ($image) {
                        $image.attr('data-post-image-id', result.id);
                        $image.attr('alt', file.name);
                    });
                })
                .catch(function (error) {
                    toastr.error(error.message || 'Görsel yüklenemedi.');
                })
                .finally(function () {
                    pendingEditorUploads--;
                });
        }

        function requestEditorImage(url, formData) {
            return fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                    'Accept': 'application/json'
                },
                credentials: 'same-origin',
                body: formData
            })
                .then(async function (response) {
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || 'Görsel yüklenemedi.');
                    return result;
                });
        }

        function uploadEditorFile(file) {
            const formData = new FormData();
            formData.append('image', file);
            return requestEditorImage(@json(route('admin.posts.images.upload', $uploadToken)), formData);
        }

        function importEditorImages(urls) {
            const formData = new FormData();
            urls.forEach(function (url, index) {
                formData.append('urls[' + index + ']', url);
            });
            return requestEditorImage(@json(route('admin.posts.images.import', $uploadToken)), formData)
                .then(function (result) { return result.images; });
        }

        function pasteHtmlWithImages(html, event) {
            const container = document.createElement('div');
            container.innerHTML = html;

            const images = Array.from(container.querySelectorAll('img')).filter(function (image) {
                if (image.hasAttribute('data-post-image-id')) return false;
                const source = image.getAttribute('src') || image.getAttribute('data-src') || image.getAttribute('data-lazy-src') || '';
                return /^https?:\/\//i.test(source) || /^data:image\//i.test(source);
            });

            if (!images.length) return;

            event.preventDefault();
            $('#body').summernote('saveRange');
            pendingEditorUploads++;
            let failedImages = 0;
            const remoteImages = images.filter(function (image) {
                const source = image.getAttribute('src') || image.getAttribute('data-src') || image.getAttribute('data-lazy-src') || '';
                return /^https?:\/\//i.test(source);
            });
            const remoteResults = remoteImages.length
                ? importEditorImages(remoteImages.map(function (image) {
                    return image.getAttribute('src') || image.getAttribute('data-src') || image.getAttribute('data-lazy-src');
                }))
                : Promise.resolve([]);

            Promise.all(images.map(async function (image) {
                const source = image.getAttribute('src') || image.getAttribute('data-src') || image.getAttribute('data-lazy-src');
                image.removeAttribute('srcset');
                image.removeAttribute('sizes');
                image.removeAttribute('data-src');
                image.removeAttribute('data-lazy-src');

                try {
                    let result;
                    if (/^data:image\//i.test(source)) {
                        const response = await fetch(source);
                        const blob = await response.blob();
                        const extension = blob.type.split('/')[1] || 'image';
                        const file = new File([blob], 'yapistirilan-gorsel.' + extension, { type: blob.type });
                        result = await uploadEditorFile(file);
                    } else {
                        const imported = await remoteResults;
                        result = imported[remoteImages.indexOf(image)];
                        if (!result || result.error) throw new Error('Görsel içe aktarılamadı.');
                    }

                    image.src = result.url;
                    image.setAttribute('data-post-image-id', result.id);
                } catch (error) {
                    image.remove();
                    failedImages++;
                }
            }))
                .then(function () {
                    $('#body').summernote('restoreRange');
                    $('#body').summernote('pasteHTML', container.innerHTML);
                    if (failedImages) toastr.warning(failedImages + ' görsel içe aktarılamadığı için yapıştırılan içerikten çıkarıldı.');
                })
                .finally(function () {
                    pendingEditorUploads--;
                });
        }

        document.getElementById('postEditForm').addEventListener('submit', function (event) {
            if (pendingEditorUploads > 0) {
                event.preventDefault();
                toastr.warning('Görsel yüklemesi tamamlanınca yazıyı kaydedin.');
            }
        });

        const fileInput = document.getElementById('cover_image');
        const cropImage = document.getElementById('coverCropImage');
        const cropModalElement = document.getElementById('coverCropModal');
        const dropzone = document.getElementById('coverDropzone');
        const cropModal = new bootstrap.Modal(cropModalElement);
        let cropper = null;
        let sourceUrl = null;
        let cropApplied = false;
        let croppedFile = null;

        function setSelectedFile(file) {
            const transfer = new DataTransfer();
            if (file) transfer.items.add(file);
            fileInput.files = transfer.files;
        }

        ['dragenter', 'dragover'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                dropzone.classList.add('is-dragging');
            });
        });

        ['dragleave', 'dragend'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function () {
                dropzone.classList.remove('is-dragging');
            });
        });

        dropzone.addEventListener('drop', function (event) {
            event.preventDefault();
            dropzone.classList.remove('is-dragging');
            const file = event.dataTransfer.files[0];
            if (!file) return;
            setSelectedFile(file);
            fileInput.dispatchEvent(new Event('change', { bubbles: true }));
        });

        dropzone.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                fileInput.click();
            }
        });

        fileInput.addEventListener('change', function () {
            const file = fileInput.files[0];
            if (!file) return;

            if (!file.type.startsWith('image/')) {
                Swal.fire({ icon: 'error', title: 'Geçersiz dosya', text: 'Lütfen geçerli bir görsel dosyası seçin.' });
                setSelectedFile(croppedFile);
                return;
            }

            cropApplied = false;
            sourceUrl = URL.createObjectURL(file);
            cropImage.src = sourceUrl;
            cropModal.show();
        });

        cropModalElement.addEventListener('shown.bs.modal', function () {
            cropper = new Cropper(cropImage, {
                aspectRatio: 16 / 9,
                viewMode: 1,
                autoCropArea: 1,
                responsive: true,
                background: false,
                movable: true,
                zoomable: true,
                rotatable: true,
                checkOrientation: true
            });
        });

        document.getElementById('cropZoomIn').addEventListener('click', function () { if (cropper) cropper.zoom(0.1); });
        document.getElementById('cropZoomOut').addEventListener('click', function () { if (cropper) cropper.zoom(-0.1); });
        document.getElementById('cropRotateLeft').addEventListener('click', function () { if (cropper) cropper.rotate(-90); });
        document.getElementById('cropRotateRight').addEventListener('click', function () { if (cropper) cropper.rotate(90); });

        document.getElementById('applyCoverCrop').addEventListener('click', function () {
            if (!cropper) return;

            const canvas = cropper.getCroppedCanvas({ width: 1600, height: 900, fillColor: '#fff' });
            canvas.toBlob(function (blob) {
                if (!blob || blob.type !== 'image/webp') {
                    Swal.fire({ icon: 'error', title: 'WebP oluşturulamadı', text: 'Lütfen güncel bir tarayıcı kullanın.' });
                    return;
                }

                const cropped = new File([blob], 'kapak-' + Date.now() + '.webp', { type: 'image/webp' });
                croppedFile = cropped;
                setSelectedFile(cropped);

                const preview = document.getElementById('coverPreview');
                preview.src = URL.createObjectURL(cropped);
                const previewWrap = document.getElementById('coverPreviewWrap');
                if (previewWrap) previewWrap.classList.remove('d-none');

                cropApplied = true;
                cropModal.hide();
            }, 'image/webp', 0.9);
        });

        cropModalElement.addEventListener('hidden.bs.modal', function () {
            if (cropper) {
                cropper.destroy();
                cropper = null;
            }
            if (sourceUrl) {
                URL.revokeObjectURL(sourceUrl);
                sourceUrl = null;
            }
            if (!cropApplied) setSelectedFile(croppedFile);
        });
    });
</script>
@endpush
