<?php

/*
 * The Bible and Message games made for the platform (Milestone 11),
 * registered in the `games` table by PlatformGameSeeder. Each is a page of
 * its own at /games/{slug}, opened in the same frame as the classic games,
 * and is played from items in `game_items` (database/data/game-items/).
 * Minimum ages are a default (the plan leaves them open): 8 for the Bible
 * games, 10 for the Message games, whose questions are written for a child
 * of ten. A steward can change them.
 *
 * Each entry: slug => [title, description, shelf, minimum age, players, picture].
 */

return [
    'finish-the-quote' => ['Finish the Quote', 'A sentence from a sermon with one word missing. Choose the word, then read the whole quote and where it comes from.', 'message', 10, '1 to 4 players, taking turns', '💬'],
    'which-sermon' => ['Which Sermon?', 'A short quote and four sermon titles. Which sermon is it from? Then see when and where it was preached.', 'message', 10, '1 to 4 players, taking turns', '📼'],
    'where-preached' => ['Where Was It Preached?', 'A sermon’s title and date. Choose the place where it was preached from four.', 'message', 10, '1 to 4 players, taking turns', '📍'],
    'sermon-timeline' => ['Sermon Timeline', 'Five sermons. Put them in the order they were preached, then see their dates.', 'message', 10, '1 to 4 players, taking turns', '🗓️'],
    'verse-builder' => ['Verse Builder', 'Rebuild a King James verse from its shuffled words. Three levels, from word groups to every word with a few extra.', 'bible', 8, '1 to 4 players, taking turns', '🧱'],
    'bible-journeys' => ['Bible Journeys', 'Follow Abraham, Israel, Elijah and Paul on a map, answering a question at every stop.', 'bible', 8, '1 to 4 players, taking turns', '🧭'],
];
