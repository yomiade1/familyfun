# Changelog

Plain-language notes on what changed for the family, newest first.

## Milestone 13: Self-host packaging and release 1.0 (2026-11-29)

- **Release 1.0.0.** Family Fun now has version numbers. Each release is
  published as a ready-made package for Coolify or Docker, and the setup file
  names the version a site runs; moving to the next is changing one number.
  (The 1.0.0 package is published when the owner tags the release.)
- **A complete install guide.** `docs/INSTALL.md` walks through setting up a
  family's site on Coolify or on a plain server, pointing a domain at it,
  first-run setup and inviting the family, in plain language with pictures.
- **Backups.** Every night the site keeps a backup of everything the family
  has made (people, homes, quizzes, articles, scores, notes, pictures) and
  keeps a week of them. A steward can make one and download it at any time
  from the new **Backups** screen, and put one back from a computer. Restoring
  is one command for whoever runs the server, and backs up what was there
  first.
- **Safe updates.** Before an update changes anything, the site backs itself
  up. If it is ever started with an older version than the one that last
  ran, it refuses to start rather than risk the family's data.
- **A Health screen** for stewards: the version, the last backup, the free
  disk space, and whether live games connect, from the server and from your
  own browser.
- **Demo mode** for showing Family Fun to others: one button fills an empty
  site with the sample family from the design (ten people in ten homes around
  the world, with scores, notes and a game night), and one takes it all away.
- **Safer.** Every page now tells the browser to load nothing from, and send
  nothing to, any other website, so the family's pages cannot be made to,
  even by mistake. Sign-in cookies are only ever sent over a secure
  connection.

## Milestone 12: Offline, data saver, translation and accessibility pass (2026-11-29)

- **Install it like an app.** On a phone, "Add to Home screen" now gives
  Family Fun its own icon and opens it full screen, straight to Home.
- **Works on a poor connection.** Pages, games and quizzes you have opened
  are kept on your device. With no connection, the classic games and the
  Bible and Message games still play, and quizzes you have practised before
  can be practised again (answers are checked on the device).
- **Scores are never lost.** A game finished with no connection is kept and
  sent when the connection comes back, with the time you really played it.
- **You can see when you are offline.** A quiet note at the top of the page
  says so. Things that need a connection (live games, the Village, the
  Studio, the steward screens) show a friendly page saying why, and what
  still works.
- **Faster on slow connections.** On a slow connection Home appears at once
  from the copy kept last time (marked as such, with a link to the newest),
  instead of waiting.
- **Data saver follows you, and turns itself on.** Your choice is kept for
  you, so it applies on your other devices too, while each device can still
  make its own choice. A phone that asks to save data, or is on a 2G
  connection, starts with data saver on.
- **Ready for other languages.** Every word now comes from the translation
  files, including the steward screens, dates and numbers. Adding a language
  is one folder of files (see `docs/TRANSLATING.md`); when there are two, a
  language picker appears at the foot of every page. Nothing is translated
  yet.
- **Accessibility checked page by page.** Every page was checked with the
  keyboard, at 200% zoom and with an automatic accessibility checker, and
  what was found was fixed. The results are in `docs/ACCESSIBILITY.md`.

## Milestone 11: New Bible and Message games (2026-11-29)

- **Six new games** on the Play screen, made for the family and drawn from
  Scripture and the sermons. Each plays alone or passed around between up to
  four players, and counts in the League when it is finished.
- **Finish the Quote** (Message): a sentence from a sermon with one word
  missing. Choose the word, then read the whole quote with its sermon and
  paragraph.
- **Which Sermon?** (Message): a short quote in which the sermon names its
  subject, and four titles. Afterwards you see when and where it was
  preached.
- **Where Was It Preached?** (Message): a sermon's title and date; choose the
  place from four.
- **Sermon Timeline** (Message): put five sermons in the order they were
  preached, and see their dates.
- **Verse Builder** (Bible): rebuild a King James verse from its shuffled
  words. Easy gives the words in small groups; Hard adds three that do not
  belong.
- **Bible Journeys** (Bible): follow Abraham, Israel out of Egypt, Elijah,
  and Paul's first journey and his voyage to Rome on a simple map, answering
  a question at every stop with its verse.
- **277 items to start with**, at least forty for every game: quotes cut word
  for word from the sermon library, sermon titles, dates and places straight
  from the catalogue, King James verses, and questions answered by the verse
  shown. Every one is live and "not yet reviewed", and listed in
  `docs/CONTENT-REVIEW.md`.
- **Something wrong?** A grown-up can flag a single item from inside a game
  ("Something wrong here? Flag it"); it leaves the game for everyone at
  once until a steward has looked.
- **Stewards** have a new **Game items** screen: review, restore or remove
  each item, and add or correct items with the same sermon and Scripture
  pickers as the Studio.
- Once a game has opened, it plays to the end with no connection.

## Milestone 10: Discover, the family encyclopedia (2026-11-29)

- **Discover** (in the menu) is a library of short articles on all three
  shelves, in the spirit of the encyclopedias families used to own. Browse by
  shelf and topic, or search for a word, a name or a place.
- **Every article has a quiz.** Read it, then press **Play the quiz** to see
  how much you remember, alone or live with the family.
- Articles are in large, easy type, and **Read aloud** reads one out with
  your browser's own voice.
- **The timeline** puts articles in order of their year, and **the atlas**
  puts them on the globe. Bible articles without a year are listed in the
  order of the Bible.
- **Forty articles to start with:** twenty on geography, science, numbers,
  history and language; ten Bible articles, every sentence with its verse;
  and ten Message articles made only of the sermons' own words, each quote
  with its sermon and paragraph, beside the sermon's title, date and place.
  Two new Message quizzes come with them, from 1951 and 1955.
- **Grown-ups can write articles** in the Studio: a title, a topic, the text
  with simple formatting, where it comes from (the same Scripture and sermon
  pickers as quizzes), its quiz, a year and a place if there is one, and one
  picture. Pictures are made small when they are uploaded and stay on your
  own server; with data saver on, a picture waits until you tap it.
- Articles follow the quiz rules: they are live at once and "not yet
  reviewed", any grown-up can flag one (it is hidden at once), and stewards
  review them under **Review articles** on the steward screens. With the
  approval setting on, family Bible and Message articles wait for a steward.

## Milestone 9: The Village (2026-11-29)

- **The Village** (in the menu) is open: a little world with a house for
  every home and the Game Hall in the middle. The lights come on where it is
  evening, and each house shows its local time.
- **See each other.** Everyone on the Village screen appears with their
  picture, and you watch each other walk about. Tap the grass to walk, tap a
  house to go to its door, or use the arrow keys.
- **Knock** at a house to wave to whoever there is in the Village right now.
  Those who are not will find your knock waiting for them.
- **Leave a note** at any house. Grown-ups write up to 280 characters;
  children choose from a list of ready-made phrases (stewards can change the
  list under **Settings**). Children never type their own words.
- **Your inbox** holds the notes and knocks left at your door, and Home tells
  you when something new is waiting. Only the family can see notes, and each
  home sees its own. Family moments says when someone left a note, never
  what it said.
- Stewards see every note under **Notes** on the steward screens and can
  remove any of them.
- Everything the picture does is also in plain lists below it, for keyboards
  and screen readers. On a poor connection you still see who is there, just
  not walking.

## Milestone 8: Scores, league, houses and badges (2026-11-29)

- **Playing counts now.** A live quiz played to the end gives every player
  who answered 20 league points, plus one for every 40 quiz points, and the
  podium says how many you earned and for which house. Finishing a game from
  the library gives 20 points.
- **The League** (in the menu): everyone in the family with their points this
  season; **houses**, the homes ranked by their average so a home of two can
  beat a home of six; and **your badges**, earned and still to earn.
- **Seasons** last three months (January to March, April to June, July to
  September, October to December). Past seasons stay one tap away.
- **Eleven badges** to start: First game, Keen player, Champion, On fire,
  Perfect round, Globetrotter, Game night, Night owl, Early bird, Explorer and
  Maker. Each says exactly how to earn it. New badges show in **Family
  moments** on Home.
- The library games now carry one extra line: a small script that tells the
  platform when a game is finished. It only watches. Played from a file, from
  the old static site or signed out, every game works and saves exactly as
  before and sends nothing. (Family History Timeline has no end, so it never
  reports one.)
- Stewards can **hide the league** in **Settings** for families who would
  rather not rank children. It then leaves the menu and Home; scores are still
  kept, so showing it again brings everything back.

## Milestone 7: Home, globe and game nights (2026-11-29)

- **Home is the family's front room now**, as in the design: a greeting in
  your own time of day, the **Got a game code?** box, and a globe with every
  home on it (it stands still with data saver on or when your device asks
  for less motion).
- **Game nights.** Any grown-up can plan one from Home: a name, a date and a
  time in their own time zone, every week if wanted, and a quiz if they like.
  Before saving, the form shows the time in every home and warns when it falls
  between 10 pm and 7 am anywhere. A weekly night stays at the same time for
  the person who planned it when the clocks change.
- Home shows **the next game night** with a countdown and its start time in
  every home. **Remind me** downloads a calendar file and puts a reminder at the
  top of every page from an hour before. At the start, once the host opens the
  lobby, the reminder becomes a **Join the game** button.
- **Around the family** shows everyone's local time and whether it is day,
  evening or night where they are.
- **Family moments** shows real things that happened: who won a live game
  (for a day after it) and new quizzes the family made. Badges and notes will
  join it when they arrive.
- **Start a live game**: a row of quizzes you can host straight from Home.
- Stewards see every game night in the steward screens, under **Game nights**.

## Milestone 6: Live quiz (2026-11-29)

- **Play a quiz together, live**, each on your own phone, wherever you are.
  Open any quiz and press **Host a live game**: you get a six-digit code to
  share. Everyone else types it in the new **Got a game code?** box on Home,
  or on the front page.
- The game runs as in the design: "3, 2, 1", each question with a timer and
  four coloured, shaped answers, then the right answer with how many chose
  each, where it comes from (the Scripture, or the sermon's title, code and
  paragraph, with the quote one tap away), a scoreboard that moves, reactions,
  and a podium at the end. Faster right answers score more, and a run of right
  answers earns a little extra.
- **Drop-proof**: lose signal and come back, and you are where the game is,
  with your score. If the live connection cannot get through at all, the game
  carries on by checking every three seconds, with a small "Reconnecting…"
  note on screen. If the host disappears for 30 seconds, the game moves on by
  itself.
- **Sounds**, with a mute button on the game screen. No sounds with data
  saver on.
- Any grown-up can host any published quiz; children can host Learning quizzes.
  Flagged quizzes and questions are never played.
- Finished games are cleared away after a day.

## Milestone 5: Quiz packs, references, review and the Studio (2026-11-29)

- **Quizzes** are here, on every shelf. A new site starts with 25: ten from
  the Bible, seven for learning about the world, and eight from the Message.
  Every Message question quotes the sermon word for word, with its title,
  code and paragraph number, so anyone can check it.
- **Practise** any quiz on your own: one question at a time, with where each
  answer comes from shown straight after you choose.
- **The Studio** lets anyone in the family make a quiz: name, shelf, picture,
  questions with two to four answers, and where each comes from. Bible
  questions need their book, chapter and verse; Message questions need their
  sermon and paragraph. Your work is kept as a draft as you type.
  A grown-up's quiz goes live straight away; a child's waits for their
  parent or a steward to have a look.
- **Flag** anything that looks wrong: it is hidden from the family at once
  until a steward has looked. Stewards see what needs them on Home and in
  the new **Review** list, where they mark quizzes and questions reviewed,
  restore them, correct them or remove them.
- Stewards can make Bible and Message quizzes written by the family wait for
  approval (in Settings; off unless turned on).
- **Save a quiz as a file** and load it in another family's Studio.
- Stewards can install the full sermon text from the new **Sermon library**
  screen. With it, the Studio shows any paragraph, searches the sermons and
  attaches exact quotes. Everything else works without it.
- A **Credits** page, linked at the foot of every page, thanks Voice of God
  Recordings, the sermon library and its licence, the golden dataset and the
  King James Version.
- [docs/CONTENT-REVIEW.md](docs/CONTENT-REVIEW.md) lists every starter
  Message question with its sermon, paragraph and answer, for review on paper.

## Milestone 4: Game library, shelves and the existing games (2026-11-28)

- **Play** now lists every game on its shelf: the Bible, the Message and
  Learning. Search by name or subject, or choose the youngest player's age to
  see only games that suit them. The Message shelf explains that its quizzes
  and games are on their way.
- Games open inside Family Fun, under a slim bar with the family's name and
  an **All games** button. The games themselves have not changed, and their
  own "All games" links now lead back to Play.
- Children whose birth year is set see only the games for their age.
- Stewards have a new **Games** screen: publish or hide a game, move it to
  another shelf, and change its description and minimum age.
- [docs/GAME-AUDIT.md](docs/GAME-AUDIT.md) lists every game with what it
  teaches. Plain Connect Four is flagged for the owner to decide whether it
  stays; until then it stays on Learning.

## Milestone 3: People, homes, invitations and sign-in (2026-11-28)

- Stewards can now add the family's homes. Pick a nearby city to fill in the
  details, type the position, or tap a small map of the whole world. Each home's city appears on
  the globe and clocks on the home page.
- Stewards add people and make each adult a personal link to share by copying
  it or through WhatsApp. The link works once and lasts 14 days. Opening it,
  the adult picks a picture and a PIN and is in.
- "Who's playing?": on a device that knows you, tap your picture and type
  your PIN. Children just tap their picture while the grown-up who looks after
  them is signed in, and they cannot open grown-up or steward screens.
- Five wrong PINs pause that person for 15 minutes. A forgotten PIN is fixed
  with a new personal link.
- Grown-ups add and change their own children from **Your children** on Home.
- Tap your picture at the top of any page to change who is playing or to sign
  out.
- The design preview at `/platform` is now for signed-in family only. Nothing
  but the home page and personal links can be opened without signing in.

## Milestone 2: Design system, settings and first-run setup (2026-11-28)

- A new site now introduces itself: the first visit leads to a short setup
  form for the family name, its colours, its main time zone, and the first
  steward's name, picture and PIN. Finishing it signs the steward in.
- The family space has its frame: a bar at the top, a menu down the side on
  computers and along the bottom on phones, with Home, Play, Village, Studio
  and League. Parts not built yet say "coming soon".
- The home page is rebuilt on the platform and shows the family's own name
  and colours. The globe is there, with no cities until homes are added.
- Stewards have their own screens at `/steward`, where the family name,
  colours, time zone and data-saver default can be changed at any time, with
  no programmer needed.
- A data saver switch at the top turns animation off on that device.
- Behind the scenes: automatic checks that pages stay small enough for slow
  connections, that every screen works by keyboard and passes an
  accessibility check in light and dark, and that every word on screen comes
  from the translation files.

## Milestone 1: Foundation and deployment (2026-11-28)

- Family Fun can now run as its own website on a server, from one Docker
  image, as well as on Cloudflare Pages. Nothing looks different yet: the same
  home page and all 31 games are there.
- The games now live at addresses starting with `/classic/` on the new server,
  for example `/classic/ark.html`. Old links such as `/ark.html` still work and
  forward to the new address.
- The games themselves are unchanged and still work opened straight from a
  file, with no internet connection.
- Behind the scenes: automatic tests check that every game opens without
  errors, on the new server, inside the Docker image and on the static site.
- New guide: [docs/INSTALL.md](docs/INSTALL.md) explains how to set the site up
  on Coolify.
