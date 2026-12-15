// window.FV3D: three.js core, orbit controls and the GLB/GLTF, OBJ and STL loaders only.
// DRACOLoader is included so GLTFLoader can decode KHR_draco_mesh_compression models with the
// vendored decoder in resources/assets/extra-viewers/draco/ (copied by ../build.mjs).
import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { DRACOLoader } from 'three/examples/jsm/loaders/DRACOLoader.js';
import { OBJLoader } from 'three/examples/jsm/loaders/OBJLoader.js';
import { STLLoader } from 'three/examples/jsm/loaders/STLLoader.js';

window.FV3D = { THREE, OrbitControls, GLTFLoader, DRACOLoader, OBJLoader, STLLoader };
