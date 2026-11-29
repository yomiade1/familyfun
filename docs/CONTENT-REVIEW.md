# Content review

One line per item of starter content written for the platform, so the owner
can review it on paper as well as on screen. Stewards review and flag on the
site; review never blocks a launch.

Milestone 7 (Home, globe and game nights) adds no content: no questions,
quotes or articles. Family moments on Home show only what the family did.

## Milestone 13

No Bible, Message or Learning content was written in Milestone 13. Demo mode
(for presentations, `database/data/demo-family.php`) adds the prototype's
sample family: names, pictures, cities, ages, league points made of finished
classic games, six of the Village's ready-made phrases and knocks, and a game
night titled "Family quiz night". It quotes nothing and teaches nothing, and
"Remove the sample family" takes it all away again.

## Milestone 11: Bible and Message games

Six new games, each played from items in `database/data/game-items/`. Every item is live and "not yet reviewed", and is reviewed and flagged on its own (steward screens, **Game items**). Message items quote the sermons word for word, or use catalogue facts only; `scripts/verify-quotes` checks every quote against the sermon library at the pinned commit and every sermon against the catalogue. Bible items are the King James text, or plain questions answered directly by the verse cited (content rule 4), each checked against the KJV text while writing.

### Finish the quote

A sentence with one word missing. The answer is the missing word; the three other words offered are ours, and are not in the quote.

| Item | Sermon | Paragraph | Quote | Answer | Other words |
|---|---|---|---|---|---|
| quote-01 | 48-0302 | 38 | Out of the store stepped a man with the blue overalls on, yellow corduroy cap, and a white mustache. | mustache | beard, scarf, coat |
| quote-02 | 48-0302 | 36 | And I had a little old Ford run-about. | Ford | Buick, Dodge, Packard |
| quote-03 | 48-0302 | 44 | And I counted sixteen men that fell off of that bridge and drowned. | sixteen | six, twelve, twenty |
| quote-04 | 48-0302 | 44 | Well, about two weeks after that, I was playing marbles with my little brother. | marbles | ball, tag, checkers |
| quote-05 | 48-0302 | 25 | Brother Emmel had on his coat, and his big heavy cap. | cap | boots, gloves, scarf |
| quote-06 | 48-0302 | 34 | And there’s an old fisherman by the name of Wiseheart, down on the river. | fisherman | farmer, teacher, miller |
| quote-07 | 48-0302 | 36 | And I happened to look over to my left, and there was a graveyard. | graveyard | river, schoolhouse, mill |
| quote-08 | 48-0302 | 44 | And I went and set down by the side of a tree. | tree | fence, house, road |
| quote-09 | 50-0820A | 29 | I seen some big old sand cranes. | cranes | geese, ducks, crows |
| quote-10 | 50-0820A | 32 | Oh, how I love a robin. | robin | sparrow, bluebird, wren |
| quote-11 | 50-0820A | 36 | They had a little old Jersey wagon, drove a little mule. | mule | horse, pony, donkey |
| quote-12 | 50-0820A | 40 | Old peppermint sticks, do you remember it? | peppermint | licorice, cinnamon, lemon |
| quote-13 | 50-0820A | 44 | I had a little half-a-gallon syrup bucket. | syrup | water, milk, paint |
| quote-14 | 50-0820A | 45 | The baby and wife were picking some violets there in the yard. | violets | roses, daisies, tulips |
| quote-15 | 50-0820A | 48 | Mama worked for the government, sewed shirts for the soldiers. | shirts | coats, boots, flags |
| quote-16 | 50-0820A | 49 | And all the boys had sleds out on the hill riding. | sleds | bicycles, ponies, wagons |
| quote-17 | 50-0820A | 42 | I remember that winter I had no coat to go to school. | coat | hat, lunch, books |
| quote-18 | 50-0820A | 26 | My mother, her father was a school teacher, and the principal of the rural schools. | teacher | doctor, farmer, preacher |
| quote-19 | 50-0820A | 40 | We’d wrap up in blankets if it was wintertime. | blankets | coats, sacks, rugs |
| quote-20 | 57-0623 | 124 | And, all of sudden, I started catching catfish, and caught a whole string of them. | catfish | trout, salmon, perch |
| quote-21 | 59-1115 | 86 | Along beside them, two sycamore trees. | sycamore | oak, maple, pine |
| quote-22 | 59-1115 | 87 | Here is people out here, the farmers picking their corn, right around this little woods. | corn | apples, cotton, beans |
| quote-23 | 59-1115 | 113 | And we were up in the mountains, hunting. | mountains | desert, valley, swamp |
| quote-24 | 55-0626A | 10 | There was no windows in the house, just a little door you opened up. | windows | chairs, beds, lamps |
| quote-25 | 55-0626A | 12 | I dropped my bucket, and I ran to the house, screaming. | bucket | hat, pole, basket |
| quote-26 | 55-0626A | 13 | We lived up on a hill, and the river was below us: a wilderness around. | river | road, town, lake |
| quote-27 | 55-0626A | 19 | And then one day I was coming down from Michigan, and I met a church group. | Michigan | Ohio, Texas, Florida |
| quote-28 | 51-0415A | 12 | He was a real full-blooded Irishman. | Irishman | Scotsman, Englishman, Dutchman |
| quote-29 | 51-0415A | 14 | It’s beef, barley, potatoes, yes, there you are, carrots. | carrots | onions, peas, beans |
| quote-30 | 51-0415A | 15 | And we had a spring down below the house. | spring | barn, garden, road |
| quote-31 | 51-0415A | 16 | Mama would skim the cream off of it to save for the butter. | butter | cake, coffee, pie |
| quote-32 | 51-0415A | 16 | My, did you ever grind coffee? | coffee | pepper, wheat, salt |
| quote-33 | 51-0415A | 14 | Mama got a big old dipper. | dipper | spoon, pitcher, bowl |
| quote-34 | 51-0415A | 15 | Used to dip the water up in an old cedar bucket with a gourd. | cedar | pine, oak, tin |
| quote-35 | 63-0630E | 9 | It’s just cactus and sand. | cactus | grass, rocks, snow |
| quote-36 | 63-0630E | 13 | I had on a black hat. | black | white, red, brown |
| quote-37 | 52-0713A | 12 | My father was hauling logs with an ox. | ox | mule, horse, tractor |
| quote-38 | 54-0902 | 37 | And when we got to Johannesburg, thousands was there to meet us. | Johannesburg | Cairo, Nairobi, Lagos |
| quote-39 | 50-0820A | 36 | We had a glass tacked on a tree on the outside and a wash bench. | glass | clock, picture, basket |
| quote-40 | 50-0820A | 35 | It was brown and crusty, you know. | crusty | soggy, sweet, salty |
| quote-41 | 55-0626A | 12 | I wanted to go fishing with the rest of the children. | fishing | swimming, hunting, skating |
| quote-42 | 51-0415A | 15 | And back under a rock, had the butter setting there, you know. | rock | tree, bridge, porch |

### Which sermon?

A quote in which the sermon names its own subject. The answer is the sermon's title; the other three titles offered come from the catalogue.

| Item | Sermon | Paragraph | Quote | Answer | Other titles |
|---|---|---|---|---|---|
| which-01 | 55-0118 | 3 | Just for a few moments now I want to speak on This Great Warrior, David. | This Great Warrior, David | The End-Time Sign Seed (62-0319); A Trumpet Gives an Uncertain Sound (63-0114); Wisdom versus Faith (62-0401) |
| which-02 | 55-0113 | 11 | And for a little subject tonight, I would take The Fundamental Foundation For Faith. | The Fundamental Foundation for Faith | The End-Time Evangelism (62-0603); Letting off Pressure (63-0113M); A Court Trial (64-0412) |
| which-03 | 55-0220A | 57 | I believe I’m going to make this meeting, if I can, on, so, on The Second Coming. | The Second Coming | Lifting Him up Out of History (58-1001); The Message to the Laodicean Church (58-0609); The Influence of Another (62-1013) |
| which-04 | 55-0403 | 60 | And we’re going to speak this morning, God willing, upon: Fellowship By Redemption. | Fellowship by Redemption | In His Presence (62-0909E); Recognizing Your Day and Its Message (64-0726M); The Feast of the Trumpets (64-0719M) |
| which-05 | 56-0115 | 9 | My subject, this morning, if we should call it such, will be the message to the church, is: The Junction Of Time. | The Junction of Time | Lifting Him up Out of History (58-1001); A Wedding Supper (56-1004); Return and Jubilee (62-1122) |
| which-06 | 56-0304 | 41 | Making A Way, would be what I’d like to speak on, tonight. | Making a Way | A Total Deliverance (59-0712); The Evidence of the Resurrection (58-0406E); A Blushing Prophet (56-1125E) |
| which-07 | 56-1125E | 1 | Now may the Lord add His blessings to the subject of A Blushing Prophet. | A Blushing Prophet | Letting off Pressure (63-0113M); Events Made Clear by Prophecy (65-0801E); The Feast of the Trumpets (64-0719M) |
| which-08 | 56-1004 | 14 | And now, our text tonight is dealing with a wedding supper. | A Wedding Supper | The Second Coming (55-0220A); Turn on the Light (64-0125); The Water Baptism (61-0120) |
| which-09 | 58-0128 | 10 | I want to speak, tonight, on The Oneness Of Unity, now, as we go straight into the Word, for this exhortation. | The Oneness of Unity | Wisdom versus Faith (62-0401); Doors in Door (65-0206); The Feast of the Trumpets (64-0719M) |
| which-10 | 58-0202 | 10 | Now, my subject that I have chosen for this afternoon is, Escape Hither, Come Quickly. | Escape Hither, Come Quickly | Recognizing Your Day and Its Message (64-0726M); The Eagle Stirring Her Nest (58-0500); A Court Trial (64-0412) |
| which-11 | 58-0406E | 13 | My subject tonight is: The Evidence Of The Resurrection. | The Evidence of the Resurrection | This Great Warrior, David (55-0118); Return and Jubilee (62-1122); The Junction of Time (56-0115) |
| which-12 | 58-0500 | 7 | I said last night I would speak tonight, the Lord willing, on: The Eagle Stirring Her Nest. | The Eagle Stirring Her Nest | Fellowship by Redemption (55-0403); The Second Coming (55-0220A); Lifting Him up Out of History (58-1001) |
| which-13 | 58-0609 | 18 | This text of Revelation here is: The Message To The Laodicean Church. | The Message to the Laodicean Church | The Time of Decision (59-0611); A Court Trial (64-0412); The Fundamental Foundation for Faith (55-0113) |
| which-14 | 58-1001 | 16 | And I wish to take then, for a text: Lifting Him Up Out Of History. | Lifting Him up Out of History | The End-Time Evangelism (62-0603); Hearing, Receiving, and Acting (60-0607); Wisdom versus Faith (62-0401) |
| which-15 | 58-1004 | 11 | Now, tonight, I have chosen for a text: Faith Is Our Victory. | Faith Is Our Victory | A Court Trial (64-0412); Lifting Him up Out of History (58-1001); A Trumpet Gives an Uncertain Sound (63-0114) |
| which-16 | 58-1005M | 51 | And I want to take for a text: Hear His Voice. | Hear His Voice | Faith Is Our Victory (58-1004); The Feast of the Trumpets (64-0719M); Where Has Thy Strength Gone, Samson? (59-0702) |
| which-17 | 59-0611 | 26 | I want to take a text tonight called this: The Time Of Decision. | The Time of Decision | Letting off Pressure (63-0113M); This Great Warrior, David (55-0118); Redemption by Power (54-0329) |
| which-18 | 59-0612 | 28 | And my subject tonight is: All The Days Of Our Life. | All the Days of Our Life | Making a Way (56-0304); Wisdom versus Faith (62-0401); Recognizing Your Day and Its Message (64-0726M) |
| which-19 | 59-0628M | 3 | And I want to speak on the subject of: A Deceived Church, By The World. | A Deceived Church, by the World | Where Has Thy Strength Gone, Samson? (59-0702); The Forgotten Beatitude (61-0425E); The Uniting Time and Sign (63-0818) |
| which-20 | 59-0702 | 4 | My subject is tonight, it’s: Where Has Thy Strength Gone, Samson? | Where Has Thy Strength Gone, Samson? | Making a Way (56-0304); Things That Are to Be (65-1205); The Time of Decision (59-0611) |
| which-21 | 59-0712 | 45 | I was thinking on this subject, of: A Total Deliverance. | A Total Deliverance | Hearing, Receiving, and Acting (60-0607); Faith Is Our Victory (58-1004); The Influence of Another (62-1013) |
| which-22 | 60-0607 | 8 | I would like to take a text from that, on about three words: Hearing, Receiving, And Acting. | Hearing, Receiving, and Acting | A Deceived Church, by the World (59-0628M); The Fundamental Foundation for Faith (55-0113); The Junction of Time (56-0115) |
| which-23 | 60-0724 | 81 | Now I want to speak tonight, the Lord willing, upon The Unchangeable Word Of God. | The Unchangeable Word of God | The Uniting Time and Sign (63-0818); A Blushing Prophet (56-1125E); The Water Baptism (61-0120) |
| which-24 | 60-0805 | 19 | On these symbols, tonight, I would like to take a subject of Lamb And Dove. | Lamb and Dove | A Blushing Prophet (56-1125E); A Deceived Church, by the World (59-0628M); Condemnation by Representation (60-1113) |
| which-25 | 60-1002 | 33 | I want to title it: The Kinsman Redeemer. | The Kinsman Redeemer | The Junction of Time (56-0115); The Fundamental Foundation for Faith (55-0113); The Choosing of a Bride (65-0429E) |
| which-26 | 60-1113 | 63 | Now I want to take a text upon the subject of: Condemnation By Representation. | Condemnation by Representation | This Great Warrior, David (55-0118); Lifting Him up Out of History (58-1001); Fellowship by Redemption (55-0403) |
| which-27 | 61-0120 | 59 | But this, we’re talking about The Water Baptism. | The Water Baptism | The End-Time Evangelism (62-0603); The Kinsman Redeemer (60-1002); Things That Are to Be (65-1205) |
| which-28 | 61-0424 | 6 | And my text tonight is this: The Greatest News Flash In History. | The Greatest News Flash in History | The Water Baptism (61-0120); The Forgotten Beatitude (61-0425E); The Junction of Time (56-0115) |
| which-29 | 61-0425E | 15 | I’m going to call this subject The Forgotten Beatitude. | The Forgotten Beatitude | The Uniting Time and Sign (63-0818); The Feast of the Trumpets (64-0719M); The Message to the Laodicean Church (58-0609) |
| which-30 | 62-0319 | 38 | Now, the text that I would like to use is this: The End-Time Sign Seed. | The End-Time Sign Seed | Where Has Thy Strength Gone, Samson? (59-0702); Lamb and Dove (60-0805); A Blushing Prophet (56-1125E) |
| which-31 | 62-0401 | 81 | Now, the subject this morning, that I chosen to teach on for a little while, is: Wisdom Versus Faith. | Wisdom versus Faith | Hearing, Receiving, and Acting (60-0607); Lamb and Dove (60-0805); This Great Warrior, David (55-0118) |
| which-32 | 62-0603 | 37 | And my title today, of this, is The End-Time Evangelism. | The End-Time Evangelism | The Forgotten Beatitude (61-0425E); The Oneness of Unity (58-0128); Escape Hither, Come Quickly (58-0202) |
| which-33 | 62-0909E | 7 | And now tonight, God willing, we’re speaking on the subject of In His Presence. | In His Presence | Hear His Voice (58-1005M); Redemption by Power (54-0329); A Blushing Prophet (56-1125E) |
| which-34 | 62-1013 | 23 | I would like to speak to the audience, tonight, upon the subject of The Influence Of Another. | The Influence of Another | This Great Warrior, David (55-0118); Fellowship by Redemption (55-0403); The End-Time Sign Seed (62-0319) |
| which-35 | 62-1122 | 23 | And I want to take the text from: Return And Jubilee. | Return and Jubilee | The End-Time Evangelism (62-0603); The Eagle Stirring Her Nest (58-0500); The Choosing of a Bride (65-0429E) |
| which-36 | 63-0113M | 38 | This might seem like a very odd text, to draw this conclusion from, but I want to take the subject this morning of: Letting Off Pressure. | Letting off Pressure | A Trumpet Gives an Uncertain Sound (63-0114); The Message to the Laodicean Church (58-0609); The Forgotten Beatitude (61-0425E) |
| which-37 | 63-0114 | 47 | And now tonight I want to speak on this: A Trumpet Gives An Uncertain Sound. | A Trumpet Gives an Uncertain Sound | In His Presence (62-0909E); The Message to the Laodicean Church (58-0609); Redemption by Power (54-0329) |
| which-38 | 63-0818 | 30 | And I want to announce this, if I call a text, before I preach on it: The Uniting Time And Sign. | The Uniting Time and Sign | Escape Hither, Come Quickly (58-0202); The Forgotten Beatitude (61-0425E); Things That Are to Be (65-1205) |
| which-39 | 63-1127 | 27 | And I want to take the text, from a text of this subject, rather, like this, The World Is Again Falling Apart. | The World Is Again Falling Apart | Condemnation by Representation (60-1113); A Wedding Supper (56-1004); The Water Baptism (61-0120) |
| which-40 | 64-0125 | 17 | Now my subject this morning is: Turn On The Light. | Turn on the Light | The Water Baptism (61-0120); Lifting Him up Out of History (58-1001); This Great Warrior, David (55-0118) |
| which-41 | 64-0412 | 36 | Now my text, this afternoon, I’m going to take out of here: A Court Trial. | A Court Trial | A Deceived Church, by the World (59-0628M); The World Is Again Falling Apart (63-1127); A Total Deliverance (59-0712) |
| which-42 | 64-0719M | 28 | Now, my subject this morning is: The Feast Of The Trumpets. | The Feast of the Trumpets | The Fundamental Foundation for Faith (55-0113); Lifting Him up Out of History (58-1001); The Eagle Stirring Her Nest (58-0500) |
| which-43 | 64-0726M | 24 | Now, my subject this morning is: Recognizing Your Day And Its Message. | Recognizing Your Day and Its Message | The Water Baptism (61-0120); Turn on the Light (64-0125); Doors in Door (65-0206) |
| which-44 | 65-0206 | 79 | Now I want to take, for just a few moments, a little text, called, Doors In Door. | Doors in Door | A Trumpet Gives an Uncertain Sound (63-0114); A Blushing Prophet (56-1125E); The Second Coming (55-0220A) |
| which-45 | 65-0429E | 29 | Now I want to take for a subject, tonight, for that: The Choosing Of A Bride. | The Choosing of a Bride | Escape Hither, Come Quickly (58-0202); Lifting Him up Out of History (58-1001); The Forgotten Beatitude (61-0425E) |
| which-46 | 65-0801E | 13 | And my subject tonight, for the topic, is: Events Made Clear By Prophecy. | Events Made Clear by Prophecy | The Time of Decision (59-0611); This Great Warrior, David (55-0118); Turn on the Light (64-0125) |
| which-47 | 65-1205 | 20 | And the subject is going to be: Things That Are To Be. | Things That Are to Be | Hearing, Receiving, and Acting (60-0607); A Deceived Church, by the World (59-0628M); The Kinsman Redeemer (60-1002) |
| which-48 | 54-0329 | 17 | Now, tonight, I’m going to speak on Redemption By Power. | Redemption by Power | Making a Way (56-0304); A Blushing Prophet (56-1125E); Faith Is Our Victory (58-1004) |

### Where was it preached?

Catalogue facts only: the title and date shown, the answer and the three other places all come from the sermon records when the game is played.

| Item | Sermon | Paragraph | Title and date shown | Answer | Other places |
|---|---|---|---|---|---|
| where-01 | 57-0915E | — | Hebrews, Chapter Seven #1, Evening of September 15th, 1957 | Jeffersonville, IN (Branham Tabernacle) | Macon, GA (55-0612); Beaumont, TX (64-0311); Oakland, CA (57-0323) |
| where-02 | 54-0721 | — | Sirs, Be of a Good Cheer, July 21st, 1954 | Chicago, IL (Lane Tech High School) | West Palm Beach, FL (53-1130); Wood River, IL (54-0217); Indianapolis, IN (56-0614) |
| where-03 | 60-0301 | — | He Careth for You, March 1st, 1960 | Phoenix, AZ (First Assembly of God) | Tallahassee, FL (53-0219); Tempe, AZ (63-0117); Birmingham, AL (64-0409) |
| where-04 | 65-1126 | — | Works Is Faith Expressed, November 26th, 1965 | Shreveport, LA (Life Tabernacle) | Zion, IL (52-0727); Tulsa, OK (60-0630); Tampa, FL (64-0416) |
| where-05 | 62-0621B | — | The Path of Life, Breakfast on June 21st, 1962 | Los Angeles, CA (First Hebrew Christian Synagogue) | Houston, TX (63-0304); Tallahassee, FL (53-0219); San Fernando, CA (55-1116) |
| where-06 | 50-0827A | — | Prodigal, Afternoon of August 27th, 1950 | Cleveland, OH (Tent Meeting) | Bangor, ME (58-0517E); Waterloo, IA (58-0202); Chicago, IL (54-0721) |
| where-07 | 53-0614E | — | I Perceive That Thou Art a Prophet, Evening of June 14th, 1953 | Connersville, IN (Roberts Park Amphitheater) | Louisville, KY (54-0403); Erie, PA (51-0728); Brooklyn, NY (56-1207) |
| where-08 | 63-0223 | — | A Door in a Door, February 23rd, 1963 | Tucson, AZ (Ramada Inn) | Waterloo, IA (58-0202); Owensboro, KY (53-1115E); Edmonton, AB (57-0806) |
| where-09 | 58-0325 | — | Faith by Experience, March 25th, 1958 | Middletown, OH (Middletown High School) | Tampa, FL (64-0416); Zion, IL (52-0727); Connersville, IN (53-0614E) |
| where-10 | 60-0612 | — | Speak to This Rock, June 12th, 1960 | Chautauqua, OH (Miami Valley Chautauqua Campgrounds) | Prince Albert, SK (56-0814); Macon, GA (55-0612); Wood River, IL (54-0217) |
| where-11 | 52-0715 | — | Faith in the Son of God, July 15th, 1952 | Hammond, IN (Civic Center) | Zion, IL (52-0727); Louisville, KY (54-0403); Sturgis, MI (57-0114) |
| where-12 | 53-1115E | — | A Greater Witness, Evening of November 15th, 1953 | Owensboro, KY (Sportcenter) | Tucson, AZ (63-0223); Los Angeles, CA (62-0621B); Greenville, SC (58-0619B) |
| where-13 | 50-0713 | — | Obey the Voice of the Angel, July 13th, 1950 | Minneapolis, MN (Tent Meeting) | Wood River, IL (54-0217); Greenville, SC (58-0619B); Cleveland, OH (50-0827A) |
| where-14 | 54-0825 | — | We Have Found Him, August 25th, 1954 | New York, NY (St. Nicholas Arena) | Tulsa, OK (60-0630); Los Angeles, CA (62-0621B); Tallahassee, FL (53-0219) |
| where-15 | 55-0612 | — | The Presence of the Lord Jesus, June 12th, 1955 | Macon, GA (Porter Stadium) | Chautauqua, OH (60-0612); Chicago, IL (54-0721); Sturgis, MI (57-0114) |
| where-16 | 55-1116 | — | The Calling of Abraham, November 16th, 1955 | San Fernando, CA (Tent Meeting) | West Palm Beach, FL (53-1130); Tallahassee, FL (53-0219); Tucson, AZ (63-0223) |
| where-17 | 59-1126 | — | Jehovah of Miracles, November 26th, 1959 | San Jose, CA (Santa Clara County Fairgrounds) | Phoenix, AZ (60-0301); Erie, PA (51-0728); Jonesboro, AR (53-0509) |
| where-18 | 64-0311 | — | God Is Identified by His Characteristics, March 11th, 1964 | Beaumont, TX (Municipal Auditorium) | Phoenix, AZ (60-0301); Birmingham, AL (64-0409); Houston, TX (63-0304) |
| where-19 | 54-0403 | — | The Hand of the Lord Came upon Him, April 3rd, 1954 | Louisville, KY (The Church of the Open Door) | Bangor, ME (58-0517E); Topeka, KS (64-0620E); Beaumont, TX (64-0311) |
| where-20 | 57-0114 | — | The Infallible Proof of the Resurrection, January 14th, 1957 | Sturgis, MI (People's Tabernacle) | Tempe, AZ (63-0117); San Fernando, CA (55-1116); Phoenix, AZ (60-0301) |
| where-21 | 56-0614 | — | God Provided a Lamb, June 14th, 1956 | Indianapolis, IN (Cadle Tabernacle) | Sturgis, MI (57-0114); Jeffersonville, IN (57-0915E); Los Angeles, CA (62-0621B) |
| where-22 | 57-0806 | — | God Projecting His Love, August 6th, 1957 | Edmonton, AB (Edmonton Arena) | Connersville, IN (53-0614E); Erie, PA (51-0728); Tampa, FL (64-0416) |
| where-23 | 58-0517E | — | The Sin of Unbelief, Evening of May 17th, 1958 | Bangor, ME () | Phoenix, AZ (60-0301); Minneapolis, MN (50-0713); Tallahassee, FL (53-0219) |
| where-24 | 60-0630 | — | God's Provided Approach to Divine Fellowship, June 30th, 1960 | Tulsa, OK (Abundant Life Building) | Louisville, KY (54-0403); Jonesboro, AR (53-0509); San Jose, CA (59-1126) |
| where-25 | 61-0214 | — | The Basis of Fellowship, February 14th, 1961 | Long Beach, CA (First Assembly of God of Long Beach) | Chautauqua, OH (60-0612); Waterloo, IA (58-0202); Phoenix, AZ (60-0301) |
| where-26 | 64-0409 | — | The Identification of Christ in All Ages, April 9th, 1964 | Birmingham, AL (National Guard Armory) | Edmonton, AB (57-0806); Indianapolis, IN (56-0614); Tulsa, OK (60-0630) |
| where-27 | 51-0717 | — | The Manifestation of the Spirit, July 17th, 1951 | Toledo, OH (Civic Auditorium) | Middletown, OH (58-0325); Long Beach, CA (61-0214); Spindale, NC (56-0420) |
| where-28 | 53-0219 | — | Accept God's Gift, February 19th, 1953 | Tallahassee, FL (Pentecostal Holiness Church) | Bakersfield, CA (64-0207); Long Beach, CA (61-0214); Prince Albert, SK (56-0814) |
| where-29 | 53-1130 | — | Has the Lord Spoken Only to Moses?, November 30th, 1953 | West Palm Beach, FL (American Legion Hall) | Erie, PA (51-0728); Oakland, CA (57-0323); Topeka, KS (64-0620E) |
| where-30 | 55-0807E | — | Leading of the Spirit of God, Evening of August 7th, 1955 | Campbellsville, KY (Methodist Campgrounds) | Connersville, IN (53-0614E); Jonesboro, AR (53-0509); Tempe, AZ (63-0117) |
| where-31 | 56-0420 | — | When Their Eyes Were Opened, April 20th, 1956 | Spindale, NC (Spindale House Recreation Center) | Beaumont, TX (64-0311); Tallahassee, FL (53-0219); Wood River, IL (54-0217) |
| where-32 | 58-0619B | — | Ye Must Be Born Again, Breakfast on June 19th, 1958 | Greenville, SC () | San Fernando, CA (55-1116); Sturgis, MI (57-0114); Tallahassee, FL (53-0219) |
| where-33 | 59-0708M | — | Dedication of Building, to the Lord, Morning of July 8th, 1959 | Cleveland, TN (Church of Faith) | Beaumont, TX (64-0311); Tampa, FL (64-0416); Indianapolis, IN (56-0614) |
| where-34 | 63-0117 | — | Awakening Jesus, January 17th, 1963 | Tempe, AZ (Full Gospel Church) | Topeka, KS (64-0620E); Edmonton, AB (57-0806); Jeffersonville, IN (57-0915E) |
| where-35 | 64-0207 | — | The Patriarch Abraham, February 7th, 1964 | Bakersfield, CA (Kern County Fairgrounds) | Toledo, OH (51-0717); Houston, TX (63-0304); Indianapolis, IN (56-0614) |
| where-36 | 64-0416 | — | And When Their Eyes Were Opened, They Knew Him, April 16th, 1964 | Tampa, FL (Mckay Auditorium) | Chicago, IL (54-0721); Long Beach, CA (61-0214); Jonesboro, AR (53-0509) |
| where-37 | 64-0620E | — | God Has a Provided Lamb, Evening of June 20th, 1964 | Topeka, KS (Municipal Auditorium) | Houston, TX (63-0304); Wood River, IL (54-0217); Middletown, OH (58-0325) |
| where-38 | 52-0727 | — | Led by the Holy Spirit, July 27th, 1952 | Zion, IL (Grace Missionary Church) | Shreveport, LA (65-1126); Wood River, IL (54-0217); Edmonton, AB (57-0806) |
| where-39 | 63-0304 | — | A Absolute, March 4th, 1963 | Houston, TX (City Auditorium) | Campbellsville, KY (55-0807E); Bangor, ME (58-0517E); Oakland, CA (57-0323) |
| where-40 | 51-0728 | — | Three Witnesses, July 28th, 1951 | Erie, PA (National Guard Armory) | Bangor, ME (58-0517E); Houston, TX (63-0304); Beaumont, TX (64-0311) |
| where-41 | 53-0509 | — | The Pillar of Fire, May 9th, 1953 | Jonesboro, AR (Bible Hour Tabernacle) | Greenville, SC (58-0619B); Chicago, IL (54-0721); Zion, IL (52-0727) |
| where-42 | 54-0217 | — | Jesus on the Authority of the Word, February 17th, 1954 | Wood River, IL (East Alton-Wood River Community High School) | Shreveport, LA (65-1126); Oakland, CA (57-0323); Chicago, IL (54-0721) |
| where-43 | 56-0814 | — | Divine Love and Sovereign Grace, August 14th, 1956 | Prince Albert, SK (Prince Albert Arena) | Tulsa, OK (60-0630); San Jose, CA (59-1126); Jonesboro, AR (53-0509) |
| where-44 | 56-1207 | — | Gifts, December 7th, 1956 | Brooklyn, NY (Maranatha Temple) | Campbellsville, KY (55-0807E); Sturgis, MI (57-0114); Zion, IL (52-0727) |
| where-45 | 57-0323 | — | God in His Word, March 23rd, 1957 | Oakland, CA (Oakland Municipal Auditorium) | Houston, TX (63-0304); Indianapolis, IN (56-0614); Owensboro, KY (53-1115E) |
| where-46 | 58-0202 | — | Escape Hither, Come Quickly, February 2nd, 1958 | Waterloo, IA (The Hippodrome) | Tulsa, OK (60-0630); Owensboro, KY (53-1115E); Indianapolis, IN (56-0614) |

### Sermon timeline

Catalogue facts only. Each round deals five of these sermons with different dates; the answer is their order by date.

| Item | Sermon | Paragraph | Title | Answer (date) | Place |
|---|---|---|---|---|---|
| timeline-01 | 47-1123 | — | The Children of Israel | November 23rd, 1947 | Phoenix, AZ |
| timeline-02 | 49-0718 | — | I Was Not Disobedient to the Heavenly Vision | July 18th, 1949 | Zion, IL |
| timeline-03 | 49-1225 | — | The Deity of Jesus Christ | December 25th, 1949 | Jeffersonville, IN |
| timeline-04 | 50-0813E | — | God Revealing Himself to His People | Evening of August 13th, 1950 | Cleveland, OH |
| timeline-05 | 50-0821 | — | The Angel and the Commission | August 21st, 1950 | Cleveland, OH |
| timeline-06 | 51-0413 | — | The Works That I Do Bear Witness of Me | April 13th, 1951 | Phoenix, AZ |
| timeline-07 | 51-0415E | — | The Hour Is Come | Evening of April 15th, 1951 | Phoenix, AZ |
| timeline-08 | 52-0713E | — | God Testifying of His Gifts | Evening of July 13th, 1952 | Hammond, IN |
| timeline-09 | 52-0810A | — | I Am the Resurrection and the Life | Afternoon of August 10th, 1952 | Chicago, IL |
| timeline-10 | 53-0607E | — | A Testimony | Evening of June 7th, 1953 | Connersville, IN |
| timeline-11 | 53-0611 | — | Show Us the Father and It'll Satisfy Us | June 11th, 1953 | Connersville, IN |
| timeline-12 | 53-1203 | — | Testimony (Raising Dead Boy) | December 3rd, 1953 | West Palm Beach, FL |
| timeline-13 | 54-0404M | — | Earnestly Contending for the Faith | Morning of April 4th, 1954 | Louisville, KY |
| timeline-14 | 54-0514 | — | The Seal of God | May 14th, 1954 | Jeffersonville, IN |
| timeline-15 | 54-0720A | — | The Maniac of Gadara | Afternoon of July 20th, 1954 | Chicago, IL |
| timeline-16 | 55-0410M | — | Proof of His Resurrection | Morning of April 10th, 1955 | Jeffersonville, IN |
| timeline-17 | 55-1004 | — | Come, Let Us Reason Together | October 4th, 1955 | Chicago, IL |
| timeline-18 | 55-1006A | — | A Hidden Life | Afternoon of October 6th, 1955 | Chicago, IL |
| timeline-19 | 56-0128 | — | Inspiration | January 28th, 1956 | Owensboro, KY |
| timeline-20 | 56-0801 | — | The Arrow of God's Deliverance Shot from a Bow | August 1st, 1956 | Shreveport, LA |
| timeline-21 | 56-1002A | — | Father, the Hour Has Come | Afternoon of October 2nd, 1956 | Chicago, IL |
| timeline-22 | 57-0421S | — | The Great and Mighty Conqueror | Sunrise Service on April 21st, 1957 | Jeffersonville, IN |
| timeline-23 | 57-0727 | — | He Was to Pass That Way | July 27th, 1957 | Tacoma, WA |
| timeline-24 | 57-0805 | — | God Manifesting His Gifts | August 5th, 1957 | Edmonton, AB |
| timeline-25 | 58-0228 | — | Thy Loving Kindness | February 28th, 1958 | Chattanooga, TN |
| timeline-26 | 58-0406E | — | The Evidence of the Resurrection | Evening of April 6th, 1958 | Jeffersonville, IN |
| timeline-27 | 58-1002 | — | But from the Beginning It Was Not so | October 2nd, 1958 | Jeffersonville, IN |
| timeline-28 | 59-0611 | — | The Time of Decision | June 11th, 1959 | Chicago, IL |
| timeline-29 | 59-0812 | — | Discerning the Body of the Lord | August 12th, 1959 | Chautauqua, OH |
| timeline-30 | 59-1121 | — | Thy Seed Shall Possess the Gate of His Enemy | November 21st, 1959 | San Jose, CA |
| timeline-31 | 60-0328 | — | Is There Anything Too Hard for the Lord? | March 28th, 1960 | Tulsa, OK |
| timeline-32 | 60-0522M | — | Adoption #3 | Morning of May 22nd, 1960 | Jeffersonville, IN |
| timeline-33 | 60-0607 | — | Hearing, Receiving, and Acting | June 7th, 1960 | Chautauqua, OH |
| timeline-34 | 61-0117 | — | The Messiah | January 17th, 1961 | Shreveport, LA |
| timeline-35 | 61-0315 | — | An Uncertain Sound | March 15th, 1961 | Middletown, OH |
| timeline-36 | 61-0903 | — | Let Your Light so Shine before Men | September 3rd, 1961 | Jeffersonville, IN |
| timeline-37 | 62-0318 | — | The Spoken Word Is the Original Seed | March 18th, 1962 | Jeffersonville, IN |
| timeline-38 | 62-0603 | — | The End-Time Evangelism | June 3rd, 1962 | Jeffersonville, IN |
| timeline-39 | 62-1104E | — | Ordination | Evening of November 4th, 1962 | Jeffersonville, IN |
| timeline-40 | 63-0421 | — | Victory Day | April 21st, 1963 | Sierra Vista, AZ |
| timeline-41 | 63-0623E | — | The Flashing Red Light of the Sign of His Coming | Evening of June 23rd, 1963 | Jeffersonville, IN |
| timeline-42 | 63-1229M | — | There Is a Man Here That Can Turn on the Light | Morning of December 29th, 1963 | Jeffersonville, IN |
| timeline-43 | 64-0125 | — | Turn on the Light | January 25th, 1964 | Phoenix, AZ |
| timeline-44 | 64-0629 | — | The Mighty God Unveiled before Us | June 29th, 1964 | Philadelphia, PA |
| timeline-45 | 64-1205 | — | The Identified Masterpiece of God | December 5th, 1964 | Yuma, AZ |
| timeline-46 | 65-0221E | — | Who Is This Melchisedec? | Evening of February 21st, 1965 | Jeffersonville, IN |
| timeline-47 | 65-0801E | — | Events Made Clear by Prophecy | Evening of August 1st, 1965 | Jeffersonville, IN |
| timeline-48 | 65-1205 | — | Things That Are to Be | December 5th, 1965 | Rialto, CA |

### Verse builder (Bible)

The verse to rebuild, word for word in the King James Version.

| Item | Reference | Verse |
|---|---|---|
| verse-01 | Genesis 1:1 | In the beginning God created the heaven and the earth. |
| verse-02 | Genesis 1:3 | And God said, Let there be light: and there was light. |
| verse-03 | Exodus 20:12 | Honour thy father and thy mother: that thy days may be long upon the land which the LORD thy God giveth thee. |
| verse-04 | Joshua 1:9 | Have not I commanded thee? Be strong and of a good courage; be not afraid, neither be thou dismayed: for the LORD thy God is with thee whithersoever thou goest. |
| verse-05 | Psalms 23:1 | The LORD is my shepherd; I shall not want. |
| verse-06 | Psalms 46:1 | God is our refuge and strength, a very present help in trouble. |
| verse-07 | Psalms 56:3 | What time I am afraid, I will trust in thee. |
| verse-08 | Psalms 118:24 | This is the day which the LORD hath made; we will rejoice and be glad in it. |
| verse-09 | Psalms 119:105 | Thy word is a lamp unto my feet, and a light unto my path. |
| verse-10 | Psalms 119:11 | Thy word have I hid in mine heart, that I might not sin against thee. |
| verse-11 | Psalms 133:1 | Behold, how good and how pleasant it is for brethren to dwell together in unity! |
| verse-12 | Psalms 150:6 | Let every thing that hath breath praise the LORD. Praise ye the LORD. |
| verse-13 | Proverbs 3:5 | Trust in the LORD with all thine heart; and lean not unto thine own understanding. |
| verse-14 | Proverbs 15:1 | A soft answer turneth away wrath: but grievous words stir up anger. |
| verse-15 | Proverbs 17:17 | A friend loveth at all times, and a brother is born for adversity. |
| verse-16 | Proverbs 20:11 | Even a child is known by his doings, whether his work be pure, and whether it be right. |
| verse-17 | Proverbs 22:6 | Train up a child in the way he should go: and when he is old, he will not depart from it. |
| verse-18 | Isaiah 40:31 | But they that wait upon the LORD shall renew their strength; they shall mount up with wings as eagles; they shall run, and not be weary; and they shall walk, and not faint. |
| verse-19 | Jeremiah 33:3 | Call unto me, and I will answer thee, and shew thee great and mighty things, which thou knowest not. |
| verse-20 | Matthew 5:9 | Blessed are the peacemakers: for they shall be called the children of God. |
| verse-21 | Matthew 5:14 | Ye are the light of the world. A city that is set on an hill cannot be hid. |
| verse-22 | Matthew 6:33 | But seek ye first the kingdom of God, and his righteousness; and all these things shall be added unto you. |
| verse-23 | Mark 16:15 | And he said unto them, Go ye into all the world, and preach the gospel to every creature. |
| verse-24 | Luke 6:31 | And as ye would that men should do to you, do ye also to them likewise. |
| verse-25 | John 1:1 | In the beginning was the Word, and the Word was with God, and the Word was God. |
| verse-26 | John 3:16 | For God so loved the world, that he gave his only begotten Son, that whosoever believeth in him should not perish, but have everlasting life. |
| verse-27 | John 8:12 | Then spake Jesus again unto them, saying, I am the light of the world: he that followeth me shall not walk in darkness, but shall have the light of life. |
| verse-28 | John 14:6 | Jesus saith unto him, I am the way, the truth, and the life: no man cometh unto the Father, but by me. |
| verse-29 | John 15:12 | This is my commandment, That ye love one another, as I have loved you. |
| verse-30 | Acts 16:31 | And they said, Believe on the Lord Jesus Christ, and thou shalt be saved, and thy house. |
| verse-31 | Romans 3:23 | For all have sinned, and come short of the glory of God; |
| verse-32 | Romans 6:23 | For the wages of sin is death; but the gift of God is eternal life through Jesus Christ our Lord. |
| verse-33 | Romans 12:21 | Be not overcome of evil, but overcome evil with good. |
| verse-34 | Ephesians 4:32 | And be ye kind one to another, tenderhearted, forgiving one another, even as God for Christ’s sake hath forgiven you. |
| verse-35 | Ephesians 6:1 | Children, obey your parents in the Lord: for this is right. |
| verse-36 | Philippians 4:4 | Rejoice in the Lord alway: and again I say, Rejoice. |
| verse-37 | Philippians 4:13 | I can do all things through Christ which strengtheneth me. |
| verse-38 | Colossians 3:20 | Children, obey your parents in all things: for this is well pleasing unto the Lord. |
| verse-39 | 2 Timothy 2:15 | Study to shew thyself approved unto God, a workman that needeth not to be ashamed, rightly dividing the word of truth. |
| verse-40 | Hebrews 11:1 | Now faith is the substance of things hoped for, the evidence of things not seen. |
| verse-41 | Hebrews 13:8 | Jesus Christ the same yesterday, and to day, and for ever. |
| verse-42 | 1 Peter 5:7 | Casting all your care upon him; for he careth for you. |
| verse-43 | 1 John 1:9 | If we confess our sins, he is faithful and just to forgive us our sins, and to cleanse us from all unrighteousness. |
| verse-44 | 1 John 4:19 | We love him, because he first loved us. |
| verse-45 | Psalms 34:8 | O taste and see that the LORD is good: blessed is the man that trusteth in him. |
| verse-46 | Matthew 19:14 | But Jesus said, Suffer little children, and forbid them not, to come unto me: for of such is the kingdom of heaven. |
| verse-47 | 1 Corinthians 13:13 | And now abideth faith, hope, charity, these three; but the greatest of these is charity. |
| verse-48 | Galatians 6:2 | Bear ye one another’s burdens, and so fulfil the law of Christ. |

### Bible journeys (Bible)

One question at each stop, answered directly by the verse cited. Map positions are approximate (traditional sites), for a simple map; no question depends on them.

| Item | Journey | Stop | Place | Question | Answer | Reference |
|---|---|---|---|---|---|---|
| stop-01 | Abraham’s journey | 1 | Ur of the Chaldees | Who took Abram and Lot out of Ur of the Chaldees? | Terah | Genesis 11:31 |
| stop-02 | Abraham’s journey | 2 | Haran | How old was Abram when he departed out of Haran? | Seventy and five years | Genesis 12:4 |
| stop-03 | Abraham’s journey | 3 | Sichem | What did Abram build at Sichem, after the LORD appeared to him? | An altar | Genesis 12:6-7 |
| stop-04 | Abraham’s journey | 4 | Beth-el | Abram pitched his tent with Beth-el on the west. What was on the east? | Hai | Genesis 12:8 |
| stop-05 | Abraham’s journey | 5 | Egypt | Why did Abram go down into Egypt? | There was a famine in the land | Genesis 12:10 |
| stop-06 | Abraham’s journey | 6 | The south | Abram went up out of Egypt very rich in cattle, in silver and in what else? | Gold | Genesis 13:1-2 |
| stop-07 | Abraham’s journey | 7 | Between Beth-el and Hai | When Abram and Lot parted, what did Lot choose? | All the plain of Jordan | Genesis 13:11 |
| stop-08 | Abraham’s journey | 8 | Hebron | In which plain, in Hebron, did Abram come and dwell? | The plain of Mamre | Genesis 13:18 |
| stop-09 | The Exodus | 1 | Rameses | About how many men on foot journeyed from Rameses to Succoth? | About six hundred thousand | Exodus 12:37 |
| stop-10 | The Exodus | 2 | Etham | What went before them by night, to give them light? | A pillar of fire | Exodus 13:20-21 |
| stop-11 | The Exodus | 3 | The Red Sea | What did the LORD use to make the sea go back all that night? | A strong east wind | Exodus 14:21 |
| stop-12 | The Exodus | 4 | Marah | Why could they not drink of the waters of Marah? | They were bitter | Exodus 15:23 |
| stop-13 | The Exodus | 5 | Elim | How many wells of water were at Elim? | Twelve | Exodus 15:27 |
| stop-14 | The Exodus | 6 | The wilderness of Sin | What did the house of Israel call the bread from heaven? | Manna | Exodus 16:31 |
| stop-15 | The Exodus | 7 | Rephidim | What would come out of the rock when Moses smote it? | Water | Exodus 17:6 |
| stop-16 | The Exodus | 8 | Mount Sinai | What were the two tables of testimony made of? | Stone | Exodus 31:18 |
| stop-17 | Paul’s first journey | 1 | Antioch | Whom did the Holy Ghost say to separate for the work? | Barnabas and Saul | Acts 13:2 |
| stop-18 | Paul’s first journey | 2 | Seleucia | From Seleucia, where did they sail? | To Cyprus | Acts 13:4 |
| stop-19 | Paul’s first journey | 3 | Salamis | At Salamis, whom did they have also as their minister? | John | Acts 13:5 |
| stop-20 | Paul’s first journey | 4 | Paphos | What was the name of the sorcerer they found at Paphos? | Bar-jesus | Acts 13:6 |
| stop-21 | Paul’s first journey | 5 | Perga | At Perga, John departed from them. Where did he return to? | Jerusalem | Acts 13:13 |
| stop-22 | Paul’s first journey | 6 | Antioch in Pisidia | On which day did they go into the synagogue at Antioch in Pisidia? | The sabbath day | Acts 13:14 |
| stop-23 | Paul’s first journey | 7 | Iconium | Who believed at Iconium? | A great multitude of the Jews and of the Greeks | Acts 14:1 |
| stop-24 | Paul’s first journey | 8 | Lystra | The man at Lystra was a cripple from his mother’s womb. What had he never done? | Walked | Acts 14:8 |
| stop-25 | Paul’s first journey | 9 | Derbe | With whom did Paul depart to Derbe the next day? | Barnabas | Acts 14:20 |
| stop-26 | Paul’s voyage to Rome | 1 | Sidon | At Sidon, who courteously entreated Paul and let him go to his friends? | Julius | Acts 27:3 |
| stop-27 | Paul’s voyage to Rome | 2 | Myra | At Myra, the centurion found a ship sailing into Italy. Where was it from? | Alexandria | Acts 27:5-6 |
| stop-28 | Paul’s voyage to Rome | 3 | The fair havens | Which city was near the place called The fair havens? | Lasea | Acts 27:8 |
| stop-29 | Paul’s voyage to Rome | 4 | Off Crete | What was the tempestuous wind called? | Euroclydon | Acts 27:13-14 |
| stop-30 | Paul’s voyage to Rome | 5 | In the storm | How many souls were in the ship in all? | Two hundred threescore and sixteen | Acts 27:37 |
| stop-31 | Paul’s voyage to Rome | 6 | Melita | What was the island called? | Melita | Acts 28:1 |
| stop-32 | Paul’s voyage to Rome | 7 | Melita | On Melita, what came out of the heat and fastened on Paul’s hand? | A viper | Acts 28:3 |
| stop-33 | Paul’s voyage to Rome | 8 | Syracuse | How many days did they tarry at Syracuse? | Three days | Acts 28:12 |
| stop-34 | Paul’s voyage to Rome | 9 | Puteoli | At Puteoli, how long did the brethren ask them to tarry? | Seven days | Acts 28:13-14 |
| stop-35 | Paul’s voyage to Rome | 10 | Rome | How long did Paul dwell in his own hired house? | Two whole years | Acts 28:30 |
| stop-36 | Elijah’s journey | 1 | The brook Cherith | What brought Elijah bread and flesh in the morning and the evening? | The ravens | 1 Kings 17:6 |
| stop-37 | Elijah’s journey | 2 | Zarephath | When Elijah came to the gate of Zarephath, what was the widow woman doing? | Gathering sticks | 1 Kings 17:10 |
| stop-38 | Elijah’s journey | 3 | Zarephath | What did not fail, along with the barrel of meal that wasted not? | The cruse of oil | 1 Kings 17:16 |
| stop-39 | Elijah’s journey | 4 | Mount Carmel | How many prophets of Baal were gathered to mount Carmel? | Four hundred and fifty | 1 Kings 18:19 |
| stop-40 | Elijah’s journey | 5 | Mount Carmel | What fell and consumed the burnt sacrifice? | The fire of the LORD | 1 Kings 18:38 |
| stop-41 | Elijah’s journey | 6 | Jezreel | Before whom did Elijah run to the entrance of Jezreel? | Ahab | 1 Kings 18:46 |
| stop-42 | Elijah’s journey | 7 | Beer-sheba | Whom did Elijah leave at Beer-sheba? | His servant | 1 Kings 19:3 |
| stop-43 | Elijah’s journey | 8 | The wilderness | Under what tree did Elijah lie and sleep? | A juniper tree | 1 Kings 19:5 |
| stop-44 | Elijah’s journey | 9 | Horeb | How long did Elijah go in the strength of that meat unto Horeb? | Forty days and forty nights | 1 Kings 19:8 |
| stop-45 | Elijah’s journey | 10 | Horeb | What came after the fire? | A still small voice | 1 Kings 19:12 |

## Milestone 10: Discover articles

Forty starter articles for Discover, each with its quiz: 10 Message, 10 Bible
and 20 Learning. All are live and "not yet reviewed". The articles are in
`database/data/articles/`, their quizzes in `database/data/packs/`.

### Message articles

Each Message article is made only of word-for-word quotes from one sermon,
with the sermon's plain facts (title, date, place) from the catalogue. Its
title and one-line summary name the sermon; there is no other text of our
own. `scripts/verify-quotes` checks every quote against the sermon library at
the pinned commit. Eight articles quote the passages behind the eight Message
packs of Milestone 5 and use those packs as their quizzes; two new sermons
have new packs, listed after the articles.

#### Experiences, 1948 (`article-message-experiences-1948`)

48-0302 Experiences, March 2nd, 1948, Phoenix, AZ. Quiz: `message-experiences-1948`.

| Article | Sermon | Paragraph | Quote |
|---|---|---|---|
| article-message-experiences-1948 | 48-0302 | 20 | He just pulled up the brakes on this old Model-T Ford he had, |
| article-message-experiences-1948 | 48-0302 | 25 | Brother Snelling said, “Well, I got to go, because I’ve got to go to work.” He was driving a tractor at Colgate, |
| article-message-experiences-1948 | 48-0302 | 25 | It was awful cold. It was wintertime. |
| article-message-experiences-1948 | 48-0302 | 35 | So then, I went up to Henryville to turn off. And they told me to turn off in Henryville. And you know where that road is leading through from Henryville, I guess. That was one muddy, muddy road. |
| article-message-experiences-1948 | 48-0302 | 38 | Out of the store stepped a man with the blue overalls on, yellow corduroy cap, and a white mustache. |
| article-message-experiences-1948 | 48-0302 | 40 | And she said, “I know you’re Brother Branham by the looks of your picture in the book.” |
| article-message-experiences-1948 | 48-0302 | 40 | There’s the sign up, “God bless our home.” |

#### A Boy from Kentucky (`article-message-a-boy-from-kentucky`)

50-0820A My Life Story, Afternoon of August 20th, 1950, Cleveland, OH. Quiz: `message-a-boy-from-kentucky`.

| Article | Sermon | Paragraph | Quote |
|---|---|---|---|
| article-message-a-boy-from-kentucky | 50-0820A | 26 | When I was borned, I weighed five pounds, little bitty boy. |
| article-message-a-boy-from-kentucky | 50-0820A | 26 | I was borned in a little log cabin, way in the mountains of Kentucky, Cumberland County, near a little creek called Renox. |
| article-message-a-boy-from-kentucky | 50-0820A | 26 | My father was a logger. |
| article-message-a-boy-from-kentucky | 50-0820A | 33 | My mother’s the mother of ten children, nine boys and a girl. I was the oldest of the family. |
| article-message-a-boy-from-kentucky | 50-0820A | 46 | I went out to the cloak room, and reached down in there, and got me a great big hand of that popcorn, went out and stood behind the schoolhouse, and eat that popcorn, and come back in. |
| article-message-a-boy-from-kentucky | 50-0820A | 49 | Brother and I didn’t have any sled, so we went down to the old country dump, got a big old dish pan. |
| article-message-a-boy-from-kentucky | 50-0820A | 51 | and said, “Well, Billy,” he said, “the—the last piece of it,” said, “just went to pieces, and—and mother taken the coat and made the dog a pallet.” And said, “It’s all ruined and gone now.” Said, “I couldn’t find a piece of it, only just one legging.” |
| article-message-a-boy-from-kentucky | 50-0820A | 70 | I said, “Charlie, look,” I said, “I can’t make her a living the way you do.” I said, “I—I—I’m only making twenty cents an hour.” |

#### The Log Cabin and the Voice (`article-message-early-days`)

52-0713A Early Spiritual Experiences, Afternoon of July 13th, 1952, Hammond, IN. Quiz: `message-early-days`.

| Article | Sermon | Paragraph | Quote |
|---|---|---|---|
| article-message-early-days | 52-0713A | 12 | And in there, in this little log cabin, that morning on April the 6th, when the midwife opened up the window, so the light could shine in |
| article-message-early-days | 52-0713A | 12 | My father was hauling logs with an ox. |
| article-message-early-days | 52-0713A | 13 | I heard a bird setting up there, and the bird was chirping. |
| article-message-early-days | 52-0713A | 13 | But a Voice spoke to me, that I was going to live near a city called New Albany. |
| article-message-early-days | 52-0713A | 13 | and I’ve been raised within four miles of New Albany, Indiana. |
| article-message-early-days | 52-0713A | 13 | I’d just entered school, and I loved fishing, and I wanted to go fishing. |
| article-message-early-days | 52-0713A | 39 | They come and got me from Piccadilly Hotel, |

#### A Meeting in Finland (`article-message-finland`)

53-1203 Testimony (Raising Dead Boy), December 3rd, 1953, West Palm Beach, FL. Quiz: `message-finland`.

| Article | Sermon | Paragraph | Quote |
|---|---|---|---|
| article-message-finland | 53-1203 | 38 | One night I went to Finland, and I’d got up to Kuopio. |
| article-message-finland | 53-1203 | 38 | They was showing me the tower, about thirty ministers, of where the—the Russians come in and bombed their little city there and so forth. |
| article-message-finland | 53-1203 | 67 | So she’d set her crutches out, and then she’d take her little shoulder, and raise her foot up like that, and shove it out like that (You see?) with her—with her shoulder like that. She’d set her crutches out, and then she’d go…And that’d throw that leg out, and that’s how she walked. And I seen her. She was about ten years old, |
| article-message-finland | 53-1203 | 67 | She lived in a tent. |
| article-message-finland | 53-1203 | 73 | Just about that time I heard her screaming, and here she come with them braces in her hands and crutches, |
| article-message-finland | 53-1203 | 73 | my brother when they taken me out, had give me two pieces of candy. |

#### Going to Africa (`article-message-africa`)

54-0902 South Africa Testimony, September 2nd, 1954, New York, NY. Quiz: `message-africa`.

| Article | Sermon | Paragraph | Quote |
|---|---|---|---|
| article-message-africa | 54-0902 | 37 | And when we got to Johannesburg, thousands was there to meet us. |
| article-message-africa | 54-0902 | 46 | just about the time it come time to take me to the platform, there come a tropical storm and liked to drown the whole bunch, never let up till round midnight. |
| article-message-africa | 54-0902 | 47 | Next day, a beautiful, clear, warm day…Just about time it come for me to go, it come a blizzard through there like to froze everybody to death. |
| article-message-africa | 54-0902 | 47 | And little Billy Paul come in; he said, “Daddy, don’t you listen to them preachers. You do what God tells you to do.” |
| article-message-africa | 54-0902 | 49 | And when I got to Durban, I got ameba, liked to died. |
| article-message-africa | 54-0902 | 49 | And I just fell off about sixty pounds of weight, |
| article-message-africa | 54-0902 | 58 | Now, I am returning back to Africa, or to India, rather, on this meeting. |

#### Fishing at Dale Hollow (`article-message-dale-hollow`)

57-0623 Believe from the Heart, June 23rd, 1957, Jeffersonville, IN. Quiz: `message-dale-hollow`.

| Article | Sermon | Paragraph | Quote |
|---|---|---|---|
| article-message-dale-hollow | 57-0623 | 123 | But when you get down to the Wolf Creek there, to the Dale Hollow,” said, “that’s going to be pretty and blue. |
| article-message-dale-hollow | 57-0623 | 124 | And, all of sudden, I started catching catfish, and caught a whole string of them. |
| article-message-dale-hollow | 57-0623 | 124 | Some of them, five pounds, apiece. |
| article-message-dale-hollow | 57-0623 | 125 | And the next morning, I went back, fishing. I caught one great big bluegill, was…or what we call the red-belly sunfish, the biggest I ever seen. |
| article-message-dale-hollow | 57-0623 | 137 | And we caught three there, just in a few minutes, and the three weighed nearly twenty pounds. |
| article-message-dale-hollow | 57-0623 | 139 | We went back up there and was fishing for bluegills, back in the little cove, with our boat. And every time, we just stopped long enough, the motor would stop. We wasn’t fishing; we were talking about God. |
| article-message-dale-hollow | 57-0623 | 151 | that little fish turned on his side and swam away from there as hard as he could go, alive again. |
| article-message-dale-hollow | 57-0623 | 171 | We’ll never forget that little cove down yonder in Fanny Creek, |

#### Out in the Woods (`article-message-squirrel-hunting`)

59-1115 My New Ministry, November 15th, 1959, Jeffersonville, IN. Quiz: `message-squirrel-hunting`.

| Article | Sermon | Paragraph | Quote |
|---|---|---|---|
| article-message-squirrel-hunting | 59-1115 | 77 | I’d get up, of a morning, to go out to the woods, real early, around four o’clock, to squirrel hunt. |
| article-message-squirrel-hunting | 59-1115 | 84 | On the 15th, deer season was opening, over in Wyoming. |
| article-message-squirrel-hunting | 59-1115 | 85 | I went way back, up into a place where I love to go, at Salem. |
| article-message-squirrel-hunting | 59-1115 | 86 | So, this morning, I made my way to the same woods, and a wind rose and begin to blow. |
| article-message-squirrel-hunting | 59-1115 | 102 | Got my rifle set for fifty yards, to drive tacks. |
| article-message-squirrel-hunting | 59-1115 | 107 | And looked back, and there sit the fox squirrel looking right at me, again. |
| article-message-squirrel-hunting | 59-1115 | 112 | out that limb went the red squirrel, stood and looked at the farmers. |
| article-message-squirrel-hunting | 59-1115 | 113 | And then on November the 7th, I was down in Kentucky. |

#### In the Arizona Desert (`article-message-javelina`)

63-0630E Is Your Life Worthy of the Gospel?, Evening of June 30th, 1963, Jeffersonville, IN. Quiz: `message-javelina`.

| Article | Sermon | Paragraph | Quote |
|---|---|---|---|
| article-message-javelina | 63-0630E | 8 | That, the—the animals, in which we were hunting, had…Wasn’t on this hill. Now it went on the other hill. I found them, the day before, and told them where to go to. I went over here, where, if they come this way, I’d just shoot up in the air and run them back that way, so that they could get their—their—their animal. So, javelina is what it was. |
| article-message-javelina | 63-0630E | 9 | I was picking those, what we call there, goat-headers. It’s something like a burr. |
| article-message-javelina | 63-0630E | 9 | Look how perfect north I am of Tucson, kind of northeast. |
| article-message-javelina | 63-0630E | 9 | there’s no trees and things like there is here. It’s just cactus and sand. |
| article-message-javelina | 63-0630E | 10 | And about, I’d say, half a mile from me, I saw a whole head of…herd of javelina, |
| article-message-javelina | 63-0630E | 11 | And I was going to put a— a little piece of Kleenex that I was going to hang on a piece of—of the mesquite there, |
| article-message-javelina | 63-0630E | 12 | They’re a wild boar, you know, and they’re pretty scary. |
| article-message-javelina | 63-0630E | 13 | I had on a black hat. |

#### Stew, Butter and Peppermint (`article-message-stew-and-peppermint`)

51-0415A Life Story, Afternoon of April 15th, 1951, Phoenix, AZ. Quiz: `message-stew-and-peppermint`.

| Article | Sermon | Paragraph | Quote |
|---|---|---|---|
| article-message-stew-and-peppermint | 51-0415A | 14 | Did you ever see one of them big old kettles, had three legs? |
| article-message-stew-and-peppermint | 51-0415A | 14 | And she’d cook mulligan stew. |
| article-message-stew-and-peppermint | 51-0415A | 15 | Used to dip the water up in an old cedar bucket with a gourd. |
| article-message-stew-and-peppermint | 51-0415A | 15 | And back under a rock, had the butter setting there, you know. |
| article-message-stew-and-peppermint | 51-0415A | 16 | So pop used to get seventy-five cents a day and a bucket of milk every night. |
| article-message-stew-and-peppermint | 51-0415A | 16 | Had an old churn, and had a lamp chimney setting on top of it, you know. |
| article-message-stew-and-peppermint | 51-0415A | 24 | I’d have this old piece of peppermint, you know. |
| article-message-stew-and-peppermint | 51-0415A | 30 | I remember in 1917, we were in school. And come a great snow in Indiana, |

#### A Log Cabin with No Floor (`article-message-cabin-no-floor`)

55-0626A My Life Story, Afternoon of June 26th, 1955, Zurich, Switzerland. Quiz: `message-cabin-no-floor`.

| Article | Sermon | Paragraph | Quote |
|---|---|---|---|
| article-message-cabin-no-floor | 55-0626A | 10 | And I was born up in the mountains in a little log cabin: no floor, just the ground. |
| article-message-cabin-no-floor | 55-0626A | 10 | Father had cut a stump in two, or log, and made a table. |
| article-message-cabin-no-floor | 55-0626A | 10 | We had no lights. We had grease in a can, and a piece of—of goods in there to burn for a wick. |
| article-message-cabin-no-floor | 55-0626A | 10 | Our mattresses on the bed was made of straw: very poor. |
| article-message-cabin-no-floor | 55-0626A | 10 | And the morning when I was born, April the sixth, 1909, at five o’clock in the morning, there was no doctor; they had a mid-wife. |
| article-message-cabin-no-floor | 55-0626A | 12 | I didn’t want to pack the water. I wanted to go fishing with the rest of the children. |
| article-message-cabin-no-floor | 55-0626A | 14 | I would go sometime with one of my father’s shoes on one feet and my mother’s on the other, and very poor. |
| article-message-cabin-no-floor | 55-0626A | 14 | I’d take a little piece of bread wrapped up and take a—a bucket with some greens in it. |

### New Message questions

The quizzes for the two articles from sermons not used before, in the same
form as the Milestone 5 list above.

#### Stew, Butter and Peppermint (`message-stew-and-peppermint`)

51-0415A Life Story, Afternoon of April 15th, 1951, Phoenix, AZ.

| Sermon | Paragraph | Question | Answer |
|---|---|---|---|
| 51-0415A | 14 | What did Mama cook? | Mulligan stew |
| 51-0415A | 14 | How many legs did the big old kettle have? | Three |
| 51-0415A | 15 | What did he dip the water up with at the spring? | A gourd |
| 51-0415A | 15 | Where was the butter kept? | Under a rock |
| 51-0415A | 16 | How much did pop get a day? | Seventy-five cents |
| 51-0415A | 16 | What was setting on top of the old churn? | A lamp chimney |
| 51-0415A | 24 | What kind of candy did he keep in his pocket? | Peppermint |
| 51-0415A | 30 | In which year did the great snow come in Indiana? | 1917 |

#### A Log Cabin with No Floor (`message-cabin-no-floor`)

55-0626A My Life Story, Afternoon of June 26th, 1955, Zurich, Switzerland.

| Sermon | Paragraph | Question | Answer |
|---|---|---|---|
| 55-0626A | 10 | What was the floor of the little log cabin? | Just the ground |
| 55-0626A | 10 | What did Father cut in two to make a table? | A stump |
| 55-0626A | 10 | What were the mattresses on the bed made of? | Straw |
| 55-0626A | 10 | They had no lights. What did they have in a can to burn? | Grease |
| 55-0626A | 10 | At what time in the morning was he born? | Five o’clock |
| 55-0626A | 12 | What did he want to do instead of packing the water? | Go fishing |
| 55-0626A | 14 | Whose shoes did he sometimes wear to school? | One of his father’s and one of his mother’s |
| 55-0626A | 14 | What was in the bucket he took to school? | Greens |

### Bible articles

Each sentence is a plain fact stated in the King James verse cited beside it
(content rule 4), with no interpretation and no dates. Each uses the
Milestone 5 Bible pack on the same chapters as its quiz.

| Article | Main reference | Quiz | Verses cited |
|---|---|---|---|
| In the Beginning (`article-bible-beginnings`) | Genesis 1:1 | `bible-beginnings` | Genesis 1:1; Genesis 1:3; Genesis 1:5; Genesis 1:10; Genesis 2:2; Genesis 2:7; Genesis 2:8; Genesis 2:21-22; Genesis 3:1; Genesis 3:20 |
| Noah and the Ark (`article-bible-noah`) | Genesis 6:14 | `bible-noah` | Genesis 6:10; Genesis 6:14; Genesis 6:15; Genesis 7:6; Genesis 7:12; Genesis 8:4; Genesis 8:7; Genesis 8:11; Genesis 9:13 |
| Moses and the Exodus (`article-bible-moses`) | Exodus 3:2 | `bible-moses` | Exodus 2:3; Exodus 2:10; Exodus 3:2; Exodus 4:3; Exodus 4:14; Exodus 7:20; Exodus 13:21; Exodus 16:31; Exodus 31:18 |
| Joshua and the Judges (`article-bible-joshua-judges`) | Joshua 6:2 | `bible-joshua-judges` | Joshua 2:1; Joshua 3:17; Joshua 6:2; Joshua 6:4; Judges 4:4; Judges 6:37; Judges 7:7; Judges 14:5 |
| David the Shepherd (`article-bible-david`) | 1 Samuel 17:40 | `bible-david` | 1 Samuel 17:12; 1 Samuel 16:11; 1 Samuel 16:23; 1 Samuel 17:4; 1 Samuel 17:36; 1 Samuel 17:40; 1 Samuel 18:1; Psalms 23:1 |
| Elijah and Elisha (`article-bible-elijah-elisha`) | 1 Kings 18:38 | `bible-elijah-elisha` | 1 Kings 17:3; 1 Kings 17:6; 1 Kings 17:9; 1 Kings 18:19; 1 Kings 18:38; 2 Kings 2:11; 2 Kings 2:13; 2 Kings 5:14 |
| Daniel and Jonah (`article-bible-daniel-jonah`) | Daniel 6:22 | `bible-daniel-jonah` | Daniel 1:12; Daniel 3:20; Daniel 3:25; Daniel 6:10; Daniel 6:22; Jonah 1:2; Jonah 1:3; Jonah 1:17 |
| The Birth of Jesus (`article-bible-birth-of-jesus`) | Luke 2:7 | `bible-birth-of-jesus` | Luke 1:26-27; Luke 1:31; Matthew 2:1; Luke 2:7; Luke 2:8; Matthew 2:2; Matthew 2:11; Luke 2:42 |
| Jesus and His Disciples (`article-bible-jesus-disciples`) | Matthew 4:18 | `bible-jesus-disciples` | Mark 1:9; Matthew 4:18; Matthew 10:2; John 2:11; John 6:9; Mark 4:39; Matthew 14:29; Luke 19:4; John 11:43 |
| The Acts of the Apostles (`article-bible-acts`) | Acts 2:3 | `bible-acts` | Acts 1:9; Acts 1:26; Acts 2:3; Acts 2:41; Acts 3:2; Acts 9:3; Acts 11:26; Acts 16:25; Acts 28:3 |

### Learning articles

General knowledge, each with a five-question quiz answered by the article's
own text.

| Article | Topic | When | Where | Quiz: question and answer |
|---|---|---|---|---|
| The River Nile (`article-learning-nile`) | geography |  | Khartoum, Sudan | On which continent is the River Nile? → Africa<br>Which way does the Nile flow? → North<br>Where do the White Nile and the Blue Nile meet? → Khartoum<br>In which country does the Blue Nile begin, at Lake Tana? → Ethiopia<br>Into which sea does the Nile empty? → The Mediterranean Sea |
| Mount Everest (`article-learning-everest`) | geography | 1953 | Mount Everest | In which mountains does Mount Everest stand? → The Himalaya<br>Everest is on the border between Nepal and which other country? → China<br>Who reached the top with Tenzing Norgay? → Edmund Hillary<br>In which year did they reach the top? → 1953<br>What do most climbers carry to help them breathe? → Bottles of oxygen |
| The Sahara Desert (`article-learning-sahara`) | geography |  | Sahara Desert | What is the largest hot desert in the world? → The Sahara<br>Which is the largest desert of all, counting cold deserts? → Antarctica<br>Which animals have carried people across the Sahara for hundreds of years? → Camels<br>What is an oasis? → A place where water comes up from under the ground<br>What covers more of the Sahara than sand dunes? → Rock, stones and gravel |
| The Five Oceans (`article-learning-oceans`) | geography |  | Mariana Trench | How many oceans is the sea divided into? → Five<br>Which is the largest ocean? → The Pacific<br>Which is the smallest ocean? → The Arctic<br>Which ocean flows all the way round Antarctica? → The Southern Ocean<br>About how much of the Earth is covered by sea? → Seven tenths |
| The Water Cycle (`article-learning-water-cycle`) | science |  |  | What warms the water and starts the water cycle? → The sun<br>What is it called when water turns into vapour and rises? → Evaporation<br>What do millions of tiny drops of water in the sky make? → A cloud<br>Rain, snow and hail falling from the sky are called what? → Precipitation<br>What is water vapour? → A gas |
| Our Solar System (`article-learning-solar-system`) | science |  |  | What is the Sun? → A star<br>How many planets travel around the Sun? → Eight<br>Which planet is closest to the Sun? → Mercury<br>Which is the largest planet? → Jupiter<br>About how long does the Earth take to go once around the Sun? → 365 days |
| How Plants Make Their Food (`article-learning-plants`) | science |  |  | What do green plants use to make their food? → Sunlight<br>What is it called when plants make food with light? → Photosynthesis<br>What does a plant take in through its roots? → Water<br>What is the green substance in leaves called? → Chlorophyll<br>Which gas do plants give out into the air? → Oxygen |
| Magnets (`article-learning-magnets`) | science |  |  | Which of these does a magnet pull? → A steel nail<br>What are the two ends of a magnet called? → Poles<br>What do two north poles do when you bring them together? → Push each other away<br>Which way does a compass needle point? → North<br>What acts like a giant magnet? → The Earth |
| The Story of Zero (`article-learning-zero`) | numbers | 628 | Bhinmal, India | In the number 205, what does the 0 mean? → No tens<br>What is 7 × 0? → 0<br>What is 9 + 0? → 9<br>Who wrote down rules for zero in the year 628? → Brahmagupta<br>Which country did Brahmagupta come from? → India |
| Roman Numerals (`article-learning-roman-numerals`) | numbers |  | Rome, Italy | What number does X stand for? → 10<br>What number does C stand for? → 100<br>What number is VI? → 6<br>What number is IV? → 4<br>Which letter stands for 1,000? → M |
| Shapes Around Us (`article-learning-shapes`) | numbers |  |  | How many sides does a hexagon have? → 6<br>How many sides does a pentagon have? → 5<br>The three angles of a triangle always add up to what? → 180 degrees<br>What shape do bees use to build their honeycomb? → Hexagons<br>Which shape has no corners at all? → A circle |
| Measuring Time (`article-learning-time`) | numbers |  |  | How many minutes make an hour? → 60<br>How many hours make a day? → 24<br>How many days does a leap year have? → 366<br>Which day is added in a leap year? → 29 February<br>About how often is there a leap year? → Every four years |
| The Pyramids of Giza (`article-learning-pyramids`) | history | about 2560 BC | Giza, Egypt | For which pharaoh was the Great Pyramid built? → Khufu<br>Who were the pharaohs? → Kings of ancient Egypt<br>The Great Sphinx has the body of which animal? → A lion<br>In which country are the pyramids of Giza? → Egypt<br>Which of the Seven Wonders of the Ancient World is still standing? → The Great Pyramid |
| The Printing Press (`article-learning-printing`) | history | about 1440 | Mainz, Germany | Before printing presses, how were books made? → They were copied out by hand<br>Who made a printing press with movable type in about 1440? → Johannes Gutenberg<br>In which country did he make it? → Germany<br>What was each letter of movable type made of? → Metal<br>Which famous book did Gutenberg print in Mainz? → A Bible |
| The First Aeroplane Flight (`article-learning-first-flight`) | history | 1903 | Kitty Hawk, North Carolina | What were the names of the Wright brothers? → Orville and Wilbur<br>In which year did they make the first powered flights? → 1903<br>Which brother flew first? → Orville<br>About how long did the first flight last? → 12 seconds<br>What kind of shop did the brothers run? → A bicycle shop |
| People on the Moon (`article-learning-moon`) | history | 1969 | Kennedy Space Center, Florida | Who was the first person to step onto the Moon? → Neil Armstrong<br>In which year did people first land on the Moon? → 1969<br>What was the small craft that landed on the Moon called? → The Eagle<br>Which astronaut stayed in orbit around the Moon? → Michael Collins<br>What was the mission called? → Apollo 11 |
| The Alphabet (`article-learning-alphabet`) | language |  |  | How many letters are in the English alphabet? → 26<br>How many letters are called vowels? → Five<br>The word alphabet comes from the first two letters of which alphabet? → The Greek alphabet<br>Which of these languages is written from right to left? → Arabic<br>Which alphabet is English written in? → The Latin alphabet |
| Nouns, Verbs and Adjectives (`article-learning-parts-of-speech`) | language |  |  | What kind of word names a person, a place or a thing? → A noun<br>In “The small dog barked”, which word is the verb? → barked<br>In “The small dog barked”, which word is the adjective? → small<br>What kind of word describes a noun? → An adjective<br>How do the names of particular places begin? → With a capital letter |
| Words from Around the World (`article-learning-borrowed-words`) | language |  |  | From which language does the word safari come? → Swahili<br>What does kindergarten mean in German? → Children’s garden<br>From which language does the word shampoo come? → Hindi<br>Through which language did chocolate come into English? → Spanish<br>Which of these words comes from Italian? → Piano |
| Punctuation Marks (`article-learning-punctuation`) | language |  |  | Which mark ends a question? → A question mark<br>What does the apostrophe in don’t show? → That letters are missing<br>Which mark shows strong feeling? → An exclamation mark<br>Which mark separates the things in a list? → A comma<br>How does every sentence begin? → With a capital letter |

## Message questions (Milestone 5)

Every starter Message question, pack by pack: the sermon code, the paragraph
number, the question and its answer. The quote shown with each question is in
`database/data/packs/message.php`, and `scripts/verify-quotes` checks each one
word for word against the sermon library at the pinned commit. All are live
and "not yet reviewed".

### Experiences, 1948 (`message-experiences-1948`)

48-0302 Experiences, March 2nd, 1948, Phoenix, AZ.

| Sermon | Paragraph | Question | Answer |
|---|---|---|---|
| 48-0302 | 25 | What was Brother Snelling driving at Colgate? | A tractor |
| 48-0302 | 25 | What time of year was it? | Wintertime |
| 48-0302 | 20 | What did the man pull up the brakes on? | An old Model-T Ford |
| 48-0302 | 35 | What was the road from Henryville like? | Muddy |
| 48-0302 | 38 | What colour was the cap of the man who stepped out of the store? | Yellow |
| 48-0302 | 38 | What colour was his mustache? | White |
| 48-0302 | 40 | How did Mrs. Nail know who he was? | By his picture in the book |
| 48-0302 | 40 | What did the sign up in the room say? | God bless our home |

### A Boy from Kentucky (`message-a-boy-from-kentucky`)

50-0820A My Life Story, Afternoon of August 20th, 1950, Cleveland, OH.

| Sermon | Paragraph | Question | Answer |
|---|---|---|---|
| 50-0820A | 26 | How much did he weigh when he was born? | Five pounds |
| 50-0820A | 26 | Where was he born? | In a little log cabin in Kentucky |
| 50-0820A | 26 | What work did his father do? | He was a logger |
| 50-0820A | 33 | How many children did his mother have? | Ten |
| 50-0820A | 46 | What did he take from the cloak room and eat behind the schoolhouse? | Popcorn |
| 50-0820A | 49 | With no sled, what did he and his brother get from the old country dump? | A big old dish pan |
| 50-0820A | 51 | What was the only piece of Lloyd’s Boy Scout suit that was left? | One legging |
| 50-0820A | 70 | How much did he tell Charlie he was making an hour? | Twenty cents |

### The Log Cabin and the Voice (`message-early-days`)

52-0713A Early Spiritual Experiences, Afternoon of July 13th, 1952, Hammond, IN.

| Sermon | Paragraph | Question | Answer |
|---|---|---|---|
| 52-0713A | 12 | What did his father haul logs with? | An ox |
| 52-0713A | 12 | Who opened up the window of the little log cabin? | The midwife |
| 52-0713A | 12 | On which morning was the window opened in the little log cabin? | April the 6th |
| 52-0713A | 13 | What did he hear chirping? | A bird |
| 52-0713A | 13 | Near which city did the Voice say he was going to live? | New Albany |
| 52-0713A | 13 | Within how many miles of New Albany was he raised? | Four miles |
| 52-0713A | 13 | What did he love and want to go and do? | Go fishing |
| 52-0713A | 39 | From which hotel did they come and get him? | Piccadilly Hotel |

### A Meeting in Finland (`message-finland`)

53-1203 Testimony (Raising Dead Boy), December 3rd, 1953, West Palm Beach, FL.

| Sermon | Paragraph | Question | Answer |
|---|---|---|---|
| 53-1203 | 38 | Which country did he go to, getting up to Kuopio? | Finland |
| 53-1203 | 38 | About how many ministers were showing him the tower? | About thirty |
| 53-1203 | 38 | Who had come in and bombed the little city? | The Russians |
| 53-1203 | 67 | About how old was the little girl on crutches? | About ten |
| 53-1203 | 67 | Where did the little girl live? | In a tent |
| 53-1203 | 73 | What did the little girl come carrying in her hands? | Her braces and crutches |
| 53-1203 | 73 | How many pieces of candy did his brother give him? | Two |

### Going to Africa (`message-africa`)

54-0902 South Africa Testimony, September 2nd, 1954, New York, NY.

| Sermon | Paragraph | Question | Answer |
|---|---|---|---|
| 54-0902 | 37 | When they got to Johannesburg, how many were there to meet them? | Thousands |
| 54-0902 | 46 | What came just as it was time to take him to the platform? | A tropical storm |
| 54-0902 | 46 | Until about what time did the storm keep going? | Round midnight |
| 54-0902 | 47 | On the next day, what came through just when it was time for him to go? | A blizzard |
| 54-0902 | 47 | Who came in and said, “Daddy, don’t you listen to them preachers”? | Little Billy Paul |
| 54-0902 | 49 | In which city did he get ameba? | Durban |
| 54-0902 | 49 | About how much weight did he fall off? | Sixty pounds |
| 54-0902 | 58 | Where was he returning to for this meeting? | India |

### Fishing at Dale Hollow (`message-dale-hollow`)

57-0623 Believe from the Heart, June 23rd, 1957, Jeffersonville, IN.

| Sermon | Paragraph | Question | Answer |
|---|---|---|---|
| 57-0623 | 123 | What would the water be like at the Dale Hollow? | Pretty and blue |
| 57-0623 | 124 | What kind of fish did he start catching? | Catfish |
| 57-0623 | 124 | How much did some of the catfish weigh apiece? | Five pounds |
| 57-0623 | 125 | What did he catch the next morning? | A great big bluegill |
| 57-0623 | 137 | About how much did the three fish weigh together? | Nearly twenty pounds |
| 57-0623 | 139 | In the little cove, what were they talking about? | God |
| 57-0623 | 151 | What did the little fish do? | It swam away, alive again |
| 57-0623 | 171 | In which creek was the little cove? | Fanny Creek |

### Out in the Woods (`message-squirrel-hunting`)

59-1115 My New Ministry, November 15th, 1959, Jeffersonville, IN.

| Sermon | Paragraph | Question | Answer |
|---|---|---|---|
| 59-1115 | 77 | About what time did he get up to go squirrel hunting? | Around four o’clock |
| 59-1115 | 84 | Where was deer season opening on the 15th? | In Wyoming |
| 59-1115 | 85 | Where was the place he loved to go? | Salem |
| 59-1115 | 86 | What rose and began to blow that morning? | A wind |
| 59-1115 | 102 | For how many yards was his rifle set? | Fifty |
| 59-1115 | 107 | What was looking right at him? | A fox squirrel |
| 59-1115 | 112 | What did the red squirrel stand and look at? | The farmers |
| 59-1115 | 113 | Where was he on November the 7th? | Down in Kentucky |

### In the Arizona Desert (`message-javelina`)

63-0630E Is Your Life Worthy of the Gospel?, Evening of June 30th, 1963, Jeffersonville, IN.

| Sermon | Paragraph | Question | Answer |
|---|---|---|---|
| 63-0630E | 8 | What kind of animal were they hunting? | Javelina |
| 63-0630E | 9 | What were the goat-headers something like? | A burr |
| 63-0630E | 9 | North of which city was he? | Tucson |
| 63-0630E | 9 | What is that desert country like? | Just cactus and sand |
| 63-0630E | 10 | About how far from him was the herd of javelina? | Half a mile |
| 63-0630E | 11 | What was he going to hang on the mesquite? | A little piece of Kleenex |
| 63-0630E | 12 | What does he say javelinas are? | A wild boar |
| 63-0630E | 13 | What colour hat did he have on? | Black |

## Bible and Learning packs (Milestone 5)

- `database/data/packs/bible.php`: 10 packs, 84 questions. Each is a plain factual question
  whose answer is stated in the King James Version verse it cites (content
  rule 4). Every answer was checked against the KJV text while writing; no
  translation is bundled.
- `database/data/packs/learning.php`: 7 packs, 56 questions of general
  knowledge (geography, science, numbers, history, words, nature).

## Milestone 9

No Bible, Message or Learning content was written in Milestone 9 (the
Village). The only words added for children to send are the ten default
ready-made phrases for notes (`lang/en/village.php`, `phrases.defaults`):
"Hello! 👋", "I miss you 💛", "I love you ❤️", "Good morning! ☀️",
"Good night! 🌙", "Come and play a game with me! 🎲", "Thank you! 🙏",
"Happy birthday! 🎂", "Well done! ⭐" and "See you at game night! 🎉". They
quote nothing and teach nothing; stewards can change them under
**Settings → Village phrases**.

## Milestone 4

No Bible, Message or Learning content was written. The game library lists
the 31 existing games with titles and descriptions copied from their own
cards; what each teaches is in `docs/GAME-AUDIT.md`. The Message shelf's
empty-state text describes the shelf and quotes no sermon.

## Milestone 3

No Bible, Message or Learning content was written in Milestone 3 (people,
homes, invitations and sign-in). The bundled city list
(`resources/data/cities.php`) is place data, not teaching content.
