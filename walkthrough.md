# The Pilgrim's Path
### A Bible-Inspired Monument Valley-Style Game

I have successfully created **The Pilgrim's Path**, an isometric puzzle game inspired by Monument Valley, entirely contained within a single offline HTML file.

---

## 🎮 How to Play

Open **[`pilgrim.html`](file:///c:/laragon/www/connect4/pilgrim.html)** in any modern web browser (phone, tablet, or desktop).

- **Movement:** Click or tap any block on the path to move the Believer to that location. The character will automatically pathfind around corners and over bridges.
- **Rotation:** Click or tap the translucent gear icons (↻) to rotate specific sections of the architecture. Rotating platforms will change which blocks connect, opening up new paths to the golden goal block.
- **Goal:** Reach the golden block in each level to complete the chapter.

---

## 🏗️ Architecture & Implementation Details

The game is built using a custom, lightweight isometric engine running directly on the HTML5 `<canvas>`.

> [!NOTE]
> ### The Engine
> - **Renderer:** A custom Painter's Algorithm sorts all 3D blocks by depth (`x + z - y`) and draws them back-to-front.
> - **Pathfinding:** A Breadth-First Search (BFS) graph algorithm dynamically calculates the shortest path from the Believer to the tapped block.
> - **Dynamic Graph:** Rotating a gear updates the internal edge connections of the node graph, literally re-wiring the paths on the fly.
> - **Audio:** The Web Audio API generates ambient, procedural drones (sine and triangle waves) for each level. **Zero external audio files are used.**

### The Six Chapters

1. **I. The Garden:** A simple introductory level teaching movement and basic rotation.
2. **II. The Tower:** A winding ascent with a vertical puzzle element.
3. **III. The Crossing:** A level featuring water blocks and expanding dry land.
4. **IV. The Valley:** A dark, winding path with deep ambient tones.
5. **V. The Den:** A multi-rotator puzzle representing the closed mouths of the lions.
6. **VI. Emmaus:** The final ascent, requiring coordination across multiple disconnected bridge segments.

---

## ✅ Verification

- **Syntax & Execution:** The generator script ran cleanly, resulting in a 450+ line, ~19KB self-contained HTML file.
- **Offline Capability:** The game uses zero external assets (no images, no audio files, no framework libraries). It is 100% self-contained in `pilgrim.html`.
- **UI/UX:** Incorporates the requested "Believer" single character, no-hint difficulty, and an end-game screen that allows the player to "Walk Again" (replay).
