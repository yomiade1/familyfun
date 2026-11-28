<?php

/*
 * The 31 classic games, registered in the `games` table by GameSeeder.
 *
 * Titles, descriptions, players and minimum ages are taken from the games'
 * own cards: the landing page for the Bible games and Connect Four, and the
 * three age pages (public/classic/ages-*.html) for the learning games. Three
 * pages give no age (Bible Connect Four, The Pilgrim's Path, Connect Four);
 * their minimum age is left empty, which means "any age", until a steward
 * sets one. Shelves follow docs/BUILD-PLAN.md, Milestone 4. What each game
 * teaches is in docs/GAME-AUDIT.md.
 *
 * Each entry: slug => [title, description, shelf, minimum age, players, picture].
 */

return [
    // The Bible shelf.
    'ark' => ['Noah’s Ark Animal Match', 'Turn over the cards, find the animal pairs, and march them into the ark.', 'bible', 5, '1 to 4 players', '🌈'],
    'charades' => ['Bible Story Charades', 'Act out Bible stories with no words and no sounds while your team races the timer.', 'bible', 5, '4 or more players, in two teams', '🎭'],
    'who-am-i' => ['Who Am I? Bible Characters', 'Guess the Bible character from three clues, or hold a name to your forehead and ask yes-or-no questions.', 'bible', 5, '3 or more players', '🔍'],
    'scramble' => ['Scripture Scramble Relay', 'Two teams race to put a Bible verse back in order, word by word. Best on a tablet or computer.', 'bible', 5, '4 or more players, in two teams', '📜'],
    'bible' => ['Bible Connect Four', 'Pick a Bible character, get four in a row, and hear their story.', 'bible', null, '2 players', '⭐'],
    'pilgrim' => ['The Pilgrim’s Path', 'Walk a path of puzzles drawn from scripture. Turn the marked sections to bridge the gaps.', 'bible', null, '1 player', '🏛️'],

    // The Learning shelf: ages 3 to 7.
    'scavenger' => ['Colour & Shape Scavenger Hunt', 'Find something red and round! Race to bring back matches, then sort and count your finds.', 'learning', 3, '1 to 6 hunters', '🔺'],
    'letter-hop' => ['Letter Hop', 'Hop to the letter that makes the sound, then say a word that starts with it. Numbers and sums too.', 'learning', 3, '1 to 6 hoppers', '🔤'],
    'feely-bag' => ['Mystery Feely Bag', 'Reach into the bag, say what you feel, and guess what it is before you pull it out.', 'learning', 3, '1 to 6 players', '👜'],
    'sink-float' => ['Sink or Float?', 'Thumbs up or thumbs down? Predict, test it in a bowl of water, and keep a tally of your guesses.', 'learning', 3, '1 or more players', '🛁'],
    'pattern-train' => ['Pattern Train', 'Red, blue, red, blue… what comes next? Build patterns and spot the sneaky mistake.', 'learning', 3, '1 or more players', '🚂'],
    'story-chain' => ['Picture Story Chain', 'Flip a picture card and add a line to the story. At the end, tell the whole story together.', 'learning', 3, '1 to 6 storytellers', '📚'],
    'simon-says' => ['Simon Says: Positions & Opposites', 'Hands above your head, stand behind a chair, walk slowly… now quickly!', 'learning', 3, '2 or more players', '🙌'],
    'count-toss' => ['Count-and-Toss', 'Feed the lions! Toss rolled-up socks into numbered bowls, then add up your score.', 'learning', 3, '1 to 6 players', '🧦'],

    // The Learning shelf: ages 8 to 12.
    'paper-bridge' => ['Paper Bridge Challenge', 'Ten sheets of paper and some tape. Whose bridge between two chairs holds the most books?', 'learning', 8, '2 to 6 teams', '🌉'],
    'multiplication-war' => ['Multiplication War', 'Flip two cards and multiply them. The biggest answer takes everyone’s cards.', 'learning', 8, '2 to 4 players', '✖️'],
    'secret-code' => ['Secret Code Treasure Hunt', 'Write clues in a secret code, hide them around the house, and crack each one to find the snacks.', 'learning', 8, '2 or more players', '🔐'],
    'quiz-bowl' => ['Family Quiz Bowl', 'Science, geography, history, the Bible, and questions about your own family. Hands on heads to buzz!', 'learning', 8, '2 to 6 teams', '🛎️'],
    'continent-corners' => ['Continent Corners', 'Kangaroo! The Nile! Pasta! Run to the right continent before everyone else.', 'learning', 8, '2 or more players', '🗺️'],
    'science-lab' => ['Kitchen Science Lab', 'A balloon that blows itself up, a tower of liquids, and dancing raisins. Predict, watch, explain.', 'learning', 8, '1 or more players', '🧪'],
    'reporter' => ['Reporter for a Day', 'Interview a grandparent or an aunt, then give a one-minute news report to the family.', 'learning', 8, '1 or more reporters', '🎙️'],
    'cookie-mystery' => ['Who Ate the Cookie?', 'Read the clue cards and fill in the logic grid to work out who, where and when.', 'learning', 8, '1 or more detectives', '🍪'],

    // The Learning shelf: ages 12 and up.
    'escape-box' => ['Escape Box', 'Five linked puzzles and 30 minutes on the clock. Each answer gives part of the code that opens the box.', 'learning', 12, '2 or more teams', '🧰'],
    'dictionary' => ['The Dictionary Game', 'A real but very strange word. Write a fake definition so good the family picks yours.', 'learning', 12, '3 to 8 players', '📖'],
    'debate' => ['Switch-Sides Debate', 'Argue that pineapple belongs on pizza, then swap sides and argue the opposite.', 'learning', 12, '2 or more players', '🗣️'],
    'budget' => ['Budget Challenge', 'Plan a month of rent, food, giving, savings and fun. Then life throws a surprise at you.', 'learning', 12, '1 to 6 teams', '💰'],
    'family-history' => ['Family History Timeline', 'Interview the elders, then build a timeline and a map of your family’s story to keep.', 'learning', 12, 'The whole family', '🌳'],
    'fermi' => ['Fermi Estimation Olympics', 'How many words are in the Bible? Reason your way, step by step, to the closest guess.', 'learning', 12, '2 to 6 teams', '🫘'],
    'mock-trial' => ['Mock Trial', 'Put the Big Bad Wolf on trial, with a judge, lawyers, witnesses and a family jury.', 'learning', 12, 'The whole family', '⚖️'],
    'spymaster' => ['Spymaster', 'Give one-word clues to lead your team to its secret words, and stay away from the trap.', 'learning', 12, '4 or more players, in two teams', '🕵️'],

    // The Learning shelf: a classic with no teaching purpose of its own,
    // flagged in docs/GAME-AUDIT.md for the owner's decision.
    'connect4' => ['Connect Four', 'The classic game for two. Drop your discs and get four in a row.', 'learning', null, '2 players', '🔴'],
];
