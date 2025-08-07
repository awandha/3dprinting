<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>3D Model Preview</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background-color: #f9f9f9;
            margin: 0;
            padding: 2rem;
            color: #333;
        }

        h2 {
            margin-bottom: 1rem;
            font-size: 1.5rem;
            color: #111;
        }

        .container {
            display: flex;
            gap: 2rem;
            align-items: flex-start;
            flex-wrap: wrap;
        }

        #viewer {
            flex: 1;
            min-width: 300px;
            height: 600px;
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .estimate {
            flex: 1;
            min-width: 280px;
            background-color: #fff;
            padding: 1.5rem;
            border-radius: 12px;
            border: 1px solid #eee;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .estimate h3 {
            font-size: 1.25rem;
            margin-bottom: 1rem;
            color: #222;
        }

        .estimate ul {
            list-style: none;
            padding-left: 0;
        }

        .estimate li {
            margin-bottom: 0.5rem;
            line-height: 1.4;
        }

        .estimate li strong {
            font-weight: 600;
            color: #000;
        }

        .error {
            color: #c00;
            font-size: 0.9rem;
        }

        pre {
            font-size: 0.8rem;
            background-color: #f3f3f3;
            padding: 0.75rem;
            border-radius: 6px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <h2>3D Model Preview</h2>

    <div class="container">
        <div id="viewer"></div>

        <div class="estimate">
            <h3>Estimated Print Details</h3>

            <?php if (isset($estimation['error'])): ?>
                <p class="error">Estimation error: <?= esc($estimation['error']) ?></p>
                <pre><?= esc(implode("\n", $estimation['output'] ?? [])) ?></pre>
            <?php else: ?>
                <ul>
                    <li><strong>Volume:</strong> <?= esc($estimation['volume_cm3'] ?? $estimation['volume'] ?? 'N/A') ?> cm³</li>
                    <li><strong>Size X:</strong> <?= esc($estimation['size_x'] ?? 'N/A') ?> mm</li>
                    <li><strong>Size Y:</strong> <?= esc($estimation['size_y'] ?? 'N/A') ?> mm</li>
                    <li><strong>Size Z:</strong> <?= esc($estimation['size_z'] ?? 'N/A') ?> mm</li>
                    <li><strong>Manifold:</strong> <?= esc($estimation['manifold'] ?? 'N/A') ?></li>
                    <li><strong>Parts:</strong> <?= esc($estimation['number_of_parts'] ?? 'N/A') ?></li>
                    <li><strong>Facets:</strong> <?= esc($estimation['number_of_facets'] ?? 'N/A') ?></li>
                    <li><strong>Estimated Weight:</strong> <?= esc($estimation['weight_g']) ?> g</li>
                    <li><strong>Estimated Print Time:</strong> <?= esc($estimation['print_time_human']) ?> (<?= esc($estimation['print_time_minutes']) ?> mins)</li>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <script type="module">
        import * as THREE from '<?= base_url('js/three.module.js') ?>';
        import { STLLoader } from '<?= base_url('js/STLLoader.js') ?>';

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(75, window.innerWidth / 600, 0.1, 1000);
        const renderer = new THREE.WebGLRenderer({ antialias: true });
        renderer.setSize(document.getElementById('viewer').clientWidth, 600);
        document.getElementById('viewer').appendChild(renderer.domElement);

        const loader = new STLLoader();
        loader.load('<?= base_url("preview-file/stl/" . $filename) ?>', function (geometry) {
            const material = new THREE.MeshNormalMaterial();
            const mesh = new THREE.Mesh(geometry, material);
            scene.add(mesh);

            const box = new THREE.Box3().setFromObject(mesh);
            const size = box.getSize(new THREE.Vector3());
            const maxDim = Math.max(size.x, size.y, size.z);
            camera.position.z = maxDim * 2;

            const animate = function () {
                requestAnimationFrame(animate);
                mesh.rotation.y += 0.01;
                renderer.render(scene, camera);
            };
            animate();
        });
    </script>
</body>
</html>
