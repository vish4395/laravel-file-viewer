// window.FV3D: three.js core, orbit controls and the GLB/GLTF, OBJ and STL loaders only.
import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { OBJLoader } from 'three/examples/jsm/loaders/OBJLoader.js';
import { STLLoader } from 'three/examples/jsm/loaders/STLLoader.js';

window.FV3D = { THREE, OrbitControls, GLTFLoader, OBJLoader, STLLoader };
