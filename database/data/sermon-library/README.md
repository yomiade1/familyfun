# Sermon library catalogue

`catalogue.json` lists every sermon in the sermon library: its code, title,
date as written, place and building, and the name of its file in the library.
It is made from the sermon files of the library at the commit pinned in
`docs/DECISIONS.md` and is seeded into the `sermons` table on every install.
It holds no sermon text. The full text is installed by a steward from the
steward screens (Sermon library).

## Credits

- **Voice of God Recordings** (https://www.branham.org): the origin of the
  sermon text.
- **Bro. William Branham Sermon Library (JSON)** by philipatosam
  (https://github.com/philipatosam/bro-william-branham-sermon-library),
  licensed CC BY-NC 4.0 (see `LICENSE` beside this file).
- **branham-player/golden-dataset**
  (https://github.com/branham-player/golden-dataset): the sermon titles,
  dates, places and buildings used by the library.

The catalogue is a copy of the library's metadata with nothing changed except
the selection of fields. A building marked unknown in the library is left
empty.
