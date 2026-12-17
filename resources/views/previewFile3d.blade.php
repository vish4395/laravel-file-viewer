<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@php
    $modelMax = (int) config('laravel-file-viewer.model.max_size', 100 * 1024 * 1024);
    $tooBig = $modelMax > 0 && ($metadata['size'] ?? 0) > $modelMax;
@endphp

@push('styles')
<style>
    #fv-3d-stage { background: var(--fv-3d-bg, #1b1e26); }
    #fv-3d-canvas { position: absolute; inset: 0; width: 100%; height: 100%; display: block; touch-action: none; outline: none; }
    .fv-3d-info { position: absolute; top: 12px; left: 12px; z-index: 5; max-width: min(320px, calc(100% - 24px)); padding: 10px 12px; border-radius: 12px; background: color-mix(in srgb, var(--fv-surface) 92%, transparent); border: 1px solid var(--fv-border); box-shadow: var(--fv-shadow); font: 12.5px/1.5 var(--fv-font); color: var(--fv-text); }
    .fv-3d-info dl { display: grid; grid-template-columns: auto 1fr; gap: 2px 12px; margin: 0; }
    .fv-3d-info dt { color: var(--fv-muted); }
    .fv-3d-info dd { margin: 0; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .fv-3d-note { margin-top: 8px; color: var(--fv-muted); }
    .fv-3d-swatch { width: 28px; height: 28px; padding: 0; border: 1px solid var(--fv-border); border-radius: 7px; background: none; cursor: pointer; }
    .fv-3d-select { height: 30px; border-radius: 8px; border: 1px solid var(--fv-border); background: var(--fv-surface); color: var(--fv-text); font: 12.5px var(--fv-font); padding: 0 6px; }
</style>
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage" id="fv-3d-stage" aria-label="{{ __('3D model') }}">
            <canvas id="fv-3d-canvas" tabindex="0" aria-label="{{ __('3D model view. Drag to rotate, scroll to zoom, right-drag to pan.') }}"></canvas>
            <aside class="fv-3d-info" id="fv-3d-info" hidden aria-label="{{ __('Model details') }}"></aside>

            <div class="fv-toolbar" role="toolbar" aria-label="{{ __('Model controls') }}" hidden>
                <button type="button" class="fv-tb-btn" data-3d="reset" aria-label="{{ __('Reset view (0)') }}" data-tip="{{ __('Reset view (0)') }}"><i class="fa-solid fa-crosshairs" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn" data-3d="rotate" aria-pressed="false" aria-label="{{ __('Auto-rotate (A)') }}" data-tip="{{ __('Auto-rotate (A)') }}"><i class="fa-solid fa-arrows-spin" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn" data-3d="wireframe" aria-pressed="false" aria-label="{{ __('Wireframe (W)') }}" data-tip="{{ __('Wireframe (W)') }}"><i class="fa-solid fa-border-none" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn" data-3d="animate" aria-pressed="false" aria-label="{{ __('Play animation (Space)') }}" data-tip="{{ __('Play animation (Space)') }}" hidden><i class="fa-solid fa-play" aria-hidden="true"></i></button>
                <span class="fv-tb-sep" aria-hidden="true"></span>
                <label class="fv-sr-only" for="fv-3d-light">{{ __('Lighting') }}</label>
                <select id="fv-3d-light" class="fv-3d-select" title="{{ __('Lighting') }}">
                    <option value="studio">{{ __('Studio light') }}</option>
                    <option value="soft">{{ __('Soft light') }}</option>
                    <option value="dramatic">{{ __('Dramatic light') }}</option>
                </select>
                <label class="fv-sr-only" for="fv-3d-bg">{{ __('Background colour') }}</label>
                <input type="color" id="fv-3d-bg" class="fv-3d-swatch" value="#1b1e26" title="{{ __('Background colour') }}">
                <span class="fv-tb-sep" aria-hidden="true"></span>
                <button type="button" class="fv-tb-btn" data-3d="info" aria-pressed="true" aria-label="{{ __('Model details (I)') }}" data-tip="{{ __('Model details (I)') }}"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
            </div>
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/extra-viewers/three.min.js') }}"></script>
<script>
(function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-3d-stage');
    var canvas = document.getElementById('fv-3d-canvas');
    var info = document.getElementById('fv-3d-info');
    var toolbar = stage.querySelector('.fv-toolbar');
    var fileUrl = @json($fileUrl);
    var ext = @json(strtolower((string) $extension));
    var downloadUrl = @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null);
    var MAX_VERTICES = @json((int) config('laravel-file-viewer.model.max_vertices', 5_000_000));
    var DRACO_ENABLED = @json((bool) config('laravel-file-viewer.model.draco', true));
    var DRACO_PATH = @json(asset('vendor/laravel-file-viewer/extra-viewers/draco'));
    var t = {
        loading: @json(__('Loading model…')),
        failed: @json(__('This model could not be displayed')),
        failedText: @json(__('The file may be damaged or use features this viewer does not support. You can still download it.')),
        noWebgl: @json(__('3D preview needs WebGL, which this browser or device does not provide.')),
        tooBig: @json(__('This model is too large to preview in the browser.')),
        tooComplex: @json(__('This model has more vertices than the viewer allows.')),
        blocked: @json(__(':n external file(s) the model refers to were not loaded.')),
        vertices: @json(__('Vertices')), triangles: @json(__('Triangles')), meshes: @json(__('Meshes')),
        materials: @json(__('Materials')), size: @json(__('Size')), animations: @json(__('Animations')), format: @json(__('Format'))
    };

    function fail(title, text) {
        UI.state(stage, 'error', { title: title || t.failed, text: text || t.failedText, download: downloadUrl, retry: function () { location.reload(); } });
    }

    if (@json($tooBig)) { fail(t.tooBig, null); return; }

    var V = window.FV3D, THREE = V && V.THREE;
    var renderer;
    try {
        renderer = new THREE.WebGLRenderer({ canvas: canvas, antialias: true, alpha: true, preserveDrawingBuffer: false });
    } catch (e) {
        fail(t.failed, t.noWebgl);
        return;
    }
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;

    var scene = new THREE.Scene();
    var camera = new THREE.PerspectiveCamera(45, 1, 0.01, 1000);
    var controls = new V.OrbitControls(camera, canvas);
    controls.enableDamping = true;
    controls.autoRotateSpeed = 1.5;

    var lights = new THREE.Group();
    scene.add(lights);
    function setLighting(preset) {
        lights.clear();
        var presets = {
            studio: [['hemi', 0xffffff, 0x444466, 1.6], ['dir', 0xffffff, 2.2, [3, 5, 4]], ['dir', 0xffffff, 0.8, [-4, 2, -3]]],
            soft: [['hemi', 0xffffff, 0x888888, 2.4], ['dir', 0xffffff, 0.6, [2, 4, 3]]],
            dramatic: [['hemi', 0x8899ff, 0x110000, 0.4], ['dir', 0xffe0c0, 3.5, [5, 3, 2]]]
        };
        (presets[preset] || presets.studio).forEach(function (l) {
            var light = l[0] === 'hemi' ? new THREE.HemisphereLight(l[1], l[2], l[3]) : new THREE.DirectionalLight(l[1], l[2]);
            if (l[0] === 'dir') light.position.set(l[3][0], l[3][1], l[3][2]);
            lights.add(light);
        });
    }
    setLighting('studio');

    // External files a model refers to (textures, .bin buffers, .mtl) are never fetched: only data
    // embedded in the file itself is used. Blocked references are counted and reported.
    var blocked = 0;
    var manager = new THREE.LoadingManager();
    manager.setURLModifier(function (url) {
        if (/^(data|blob):/i.test(url)) return url;
        blocked++;
        return 'data:application/octet-stream;base64,';
    });

    // The vendored Draco decoder (first-party assets, same origin) loads through its own manager, which
    // allows exactly these three files. No URL from the model ever reaches it, so a model cannot use the
    // decoder folder as a prefix (`draco/../../...`) to make the viewer fetch other same-origin URLs.
    var DRACO_FILES = ['draco_decoder.js', 'draco_decoder.wasm', 'draco_wasm_wrapper.js'].map(function (f) { return DRACO_PATH + '/' + f; });
    var dracoManager = new THREE.LoadingManager();
    dracoManager.setURLModifier(function (url) {
        return DRACO_FILES.indexOf(url) !== -1 ? url : 'data:application/octet-stream;base64,';
    });

    function tooComplex() {
        var e = new Error('Too many vertices');
        e.tooComplex = true;
        return e;
    }

    // Vertices the glTF declares for its Draco-compressed primitives (the POSITION accessor's count,
    // which the KHR_draco_mesh_compression spec requires). Checked before anything is decoded, so a tiny
    // file that expands to a huge mesh is refused without downloading or running the decoder.
    function dracoDeclaredVertices(buffer) {
        var json;
        try {
            var bytes = new Uint8Array(buffer), view = new DataView(buffer);
            if (bytes.length >= 20 && view.getUint32(0, true) === 0x46546C67) {
                // GLB: 12-byte header, then the JSON chunk (length, type 'JSON', data).
                if (view.getUint32(16, true) !== 0x4E4F534A) return 0;
                json = JSON.parse(new TextDecoder().decode(bytes.subarray(20, 20 + view.getUint32(12, true))));
            } else {
                json = JSON.parse(new TextDecoder().decode(bytes));
            }
        } catch (e) {
            return 0;
        }
        var total = 0, accessors = json.accessors || [];
        (json.meshes || []).forEach(function (mesh) {
            (mesh.primitives || []).forEach(function (p) {
                if (!p.extensions || !p.extensions.KHR_draco_mesh_compression || !p.attributes) return;
                var a = accessors[p.attributes.POSITION];
                total += a && Number(a.count) > 0 ? Number(a.count) : 0;
            });
        });
        return total;
    }

    var model, mixer, clock = new THREE.Clock(), home = null, wireframe = false;

    function resize() {
        var w = stage.clientWidth, h = stage.clientHeight;
        renderer.setSize(w, h, false);
        camera.aspect = w / Math.max(1, h);
        camera.updateProjectionMatrix();
    }
    new ResizeObserver(resize).observe(stage);
    resize();

    function frame() {
        var box = new THREE.Box3().setFromObject(model);
        var size = box.getSize(new THREE.Vector3()), center = box.getCenter(new THREE.Vector3());
        var radius = Math.max(size.length() / 2, 1e-6);
        var dist = radius / Math.sin(THREE.MathUtils.degToRad(camera.fov / 2)) * 1.1;
        camera.near = dist / 1000; camera.far = dist * 1000; camera.updateProjectionMatrix();
        camera.position.copy(center).add(new THREE.Vector3(1, 0.6, 1).normalize().multiplyScalar(dist));
        controls.target.copy(center);
        controls.update();
        home = { position: camera.position.clone(), target: center.clone() };
        return size;
    }

    function stats(size, clips) {
        var vertices = 0, triangles = 0, meshes = 0, materials = new Set();
        model.traverse(function (o) {
            if (!o.isMesh || !o.geometry) return;
            meshes++;
            var g = o.geometry, count = g.attributes.position ? g.attributes.position.count : 0;
            vertices += count;
            triangles += g.index ? g.index.count / 3 : count / 3;
            (Array.isArray(o.material) ? o.material : [o.material]).forEach(function (m) { if (m) materials.add(m.uuid); });
        });
        var fmt = function (n) { return Math.round(n).toLocaleString(document.documentElement.lang); };
        var dims = [size.x, size.y, size.z].map(function (v) { return (Math.round(v * 1000) / 1000).toLocaleString(document.documentElement.lang); }).join(' × ');
        var rows = [[t.format, ext.toUpperCase()], [t.vertices, fmt(vertices)], [t.triangles, fmt(triangles)], [t.meshes, fmt(meshes)], [t.materials, fmt(materials.size)], [t.size, dims]];
        if (clips) rows.push([t.animations, fmt(clips)]);
        var dl = document.createElement('dl');
        rows.forEach(function (r) {
            var dt = document.createElement('dt'); dt.textContent = r[0];
            var dd = document.createElement('dd'); dd.textContent = r[1];
            dl.appendChild(dt); dl.appendChild(dd);
        });
        info.textContent = '';
        info.appendChild(dl);
        if (blocked) {
            var note = document.createElement('p');
            note.className = 'fv-3d-note';
            note.textContent = t.blocked.replace(':n', blocked);
            info.appendChild(note);
        }
        info.hidden = false;
        UI.meta('model', fmt(triangles) + ' ' + t.triangles.toLowerCase());
        return vertices;
    }

    function parse(buffer) {
        return new Promise(function (resolve, reject) {
            if (ext === 'glb' || ext === 'gltf') {
                var loader = new V.GLTFLoader(manager);
                if (DRACO_ENABLED && V.DRACOLoader) {
                    if (dracoDeclaredVertices(buffer) > MAX_VERTICES) { reject(tooComplex()); return; }
                    // No preload(): the decoder downloads only if the model actually uses Draco.
                    var dracoLoader = new V.DRACOLoader(dracoManager);
                    dracoLoader.setDecoderPath(DRACO_PATH + '/');
                    // Declared counts can lie: also count what the decoder really produced, and stop
                    // before the scene is built once the total passes the limit. Each mesh is decoded
                    // inside three.js's worker before it can be counted, so decode one mesh at a time and
                    // stop the workers on the first overflow: a lying file costs at most one mesh's decode
                    // (bounded by the decoder's WebAssembly memory), never the GPU upload or rendering.
                    dracoLoader.setWorkerLimit(1);
                    var decoded = 0, decodeGeometry = dracoLoader.decodeGeometry.bind(dracoLoader);
                    dracoLoader.decodeGeometry = function (buf, config) {
                        return decodeGeometry(buf, config).then(function (geometry) {
                            var position = geometry.getAttribute('position');
                            decoded += position ? position.count : 0;
                            if (decoded > MAX_VERTICES) {
                                geometry.dispose();
                                dracoLoader.dispose();
                                throw tooComplex();
                            }
                            return geometry;
                        });
                    };
                    loader.setDRACOLoader(dracoLoader);
                }
                loader.parse(buffer, '', function (gltf) { resolve({ object: gltf.scene, clips: gltf.animations || [] }); }, reject);
            } else if (ext === 'stl') {
                var geometry = new V.STLLoader(manager).parse(buffer);
                geometry.computeVertexNormals();
                var mat = new THREE.MeshStandardMaterial({ color: geometry.hasColors ? 0xffffff : 0x9aa4b8, vertexColors: !!geometry.hasColors, metalness: 0.1, roughness: 0.6 });
                resolve({ object: new THREE.Mesh(geometry, mat), clips: [] });
            } else if (ext === 'obj') {
                // mtllib references are ignored: materials from other files are never fetched.
                var obj = new V.OBJLoader(manager).parse(new TextDecoder().decode(buffer));
                obj.traverse(function (o) { if (o.isMesh && (!o.material || o.material.type === 'MeshPhongMaterial')) o.material = new THREE.MeshStandardMaterial({ color: 0x9aa4b8, roughness: 0.6 }); });
                resolve({ object: obj, clips: [] });
            } else {
                reject(new Error('Unsupported model type'));
            }
        });
    }

    function render() {
        requestAnimationFrame(render);
        if (mixer && toolbar.querySelector('[data-3d="animate"]').getAttribute('aria-pressed') === 'true') mixer.update(clock.getDelta()); else clock.getDelta();
        controls.update();
        renderer.render(scene, camera);
    }

    UI.state(stage, 'loading', { title: t.loading, progress: true });
    fetch(fileUrl).then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        var total = Number(res.headers.get('Content-Length')) || 0;
        if (!res.body || !total) return res.arrayBuffer();
        var reader = res.body.getReader(), received = 0, chunks = [];
        return (function pump() {
            return reader.read().then(function (r) {
                if (r.done) { var out = new Uint8Array(received), o = 0; chunks.forEach(function (c) { out.set(c, o); o += c.length; }); return out.buffer; }
                chunks.push(r.value); received += r.value.length; UI.progress(stage, received / total);
                return pump();
            });
        })();
    }).then(parse).then(function (result) {
        model = result.object;
        scene.add(model);
        var size = frame();
        if (stats(size, result.clips.length) > MAX_VERTICES) {
            scene.remove(model);
            fail(t.failed, t.tooComplex);
            return;
        }
        if (result.clips.length) {
            mixer = new THREE.AnimationMixer(model);
            result.clips.forEach(function (clip) { mixer.clipAction(clip).play(); });
            var anim = toolbar.querySelector('[data-3d="animate"]');
            anim.hidden = false;
            anim.setAttribute('aria-pressed', 'true');
        }
        UI.state(stage, false);
        toolbar.hidden = false;
        render();
    }).catch(function (e) { if (e && e.tooComplex) fail(t.failed, t.tooComplex); else fail(); });

    function toggle(name, on) {
        var b = toolbar.querySelector('[data-3d="' + name + '"]');
        on = on === undefined ? b.getAttribute('aria-pressed') !== 'true' : on;
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
        return on;
    }
    var actions = {
        reset: function () { if (!home) return; camera.position.copy(home.position); controls.target.copy(home.target); controls.update(); },
        rotate: function () { controls.autoRotate = toggle('rotate'); },
        wireframe: function () {
            wireframe = toggle('wireframe');
            model && model.traverse(function (o) { if (o.isMesh) (Array.isArray(o.material) ? o.material : [o.material]).forEach(function (m) { if (m) m.wireframe = wireframe; }); });
        },
        animate: function () { if (mixer) toggle('animate'); },
        info: function () { info.hidden = !toggle('info'); }
    };
    toolbar.addEventListener('click', function (e) { var b = e.target.closest('[data-3d]'); if (b && actions[b.dataset['3d']]) actions[b.dataset['3d']](); });
    document.getElementById('fv-3d-light').addEventListener('change', function () { setLighting(this.value); });
    document.getElementById('fv-3d-bg').addEventListener('input', function () { stage.style.setProperty('--fv-3d-bg', this.value); });
    UI.keys({ '0': actions.reset, a: actions.rotate, w: actions.wireframe, i: actions.info, ' ': actions.animate });
})();
</script>
@endpush
