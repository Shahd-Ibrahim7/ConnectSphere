<?php

/*
 * Static text pools used by the seeders so that the demo data reads like a real social network.
 */

return [
    'female_first' => ['Mariam', 'Farida', 'Aya', 'Nada', 'Heba', 'Reem', 'Jana', 'Malak', 'Habiba', 'Nermine', 'Amira', 'Shaimaa', 'Esraa', 'Dalia', 'Mai', 'Sherine', 'Lamiaa', 'Rawan', 'Judy', 'Passant', 'Radwa', 'Basma', 'Doaa', 'Eman', 'Ghada', 'Hagar', 'Israa', 'Kholoud', 'Lina', 'Menna', 'Nourhan', 'Rola', 'Soha', 'Tasneem', 'Yara'],
    'male_first' => ['Ahmed', 'Mohamed', 'Mahmoud', 'Khaled', 'Tarek', 'Hassan', 'Ibrahim', 'Amr', 'Hossam', 'Sherif', 'Mazen', 'Adham', 'Ziad', 'Kareem', 'Marwan', 'Walid', 'Ramy', 'Fady', 'Samer', 'Hazem', 'Bassem', 'Tamer', 'Wael', 'Moataz', 'Seif', 'Abdallah', 'Belal', 'Diaa', 'Essam', 'Fouad', 'Gamal', 'Hisham', 'Islam', 'Magdy', 'Nabil'],
    'last' => ['Adel', 'Ahmed', 'Mahmoud', 'Hassan', 'Gamal', 'Khaled', 'Tarek', 'Elshamy', 'Mansour', 'Fathy', 'Nabil', 'Reda', 'Zaki', 'Hossam', 'Samir', 'Fouad', 'Saad', 'Aboelela', 'Ismail', 'Salem', 'Abdelrahman', 'Farouk', 'Helmy', 'Lotfy', 'Maher', 'Naguib', 'Okasha', 'Rashad', 'Shehata', 'Wahba', 'Yassin', 'Zayed'],
    'locations' => ['Cairo, Egypt', 'Giza, Egypt', 'Alexandria, Egypt', 'Mansoura, Egypt', 'Tanta, Egypt', 'Hurghada, Egypt', 'Dahab, Egypt', 'Luxor, Egypt', 'Aswan, Egypt', 'Port Said, Egypt', 'Ismailia, Egypt', 'Sharm El Sheikh, Egypt', 'Zagazig, Egypt', 'Assiut, Egypt'],
    'jobs' => ['Software Engineer', 'Frontend Developer', 'Backend Engineer', 'UX Designer', 'Graphic Designer', 'Data Analyst', 'Product Manager', 'Marketing Specialist', 'Photographer', 'Teacher', 'Pharmacist', 'Civil Engineer', 'Architect', 'Student', 'Content Creator', 'Accountant', 'Translator', 'Doctor', 'Mechanical Engineer', 'Journalist', 'Chef', 'Cybersecurity Analyst', 'DevOps Engineer', 'Illustrator', 'Entrepreneur'],
    'bios' => [
        'Coffee first, everything else second.', 'Building things, breaking things, learning from both.', 'Collecting sunsets and good conversations.',
        'Always up for a road trip or a good book.', 'Proud nerd. Part-time dreamer.', 'Living between deadlines and daydreams.',
        'Believer in small steps and big plans.', 'Food, films and long walks by the sea.', 'Curious about people, code and coffee.',
        'Here for the good vibes only.', 'Learning something new every day.', 'Sharing the little moments that make life better.',
        'Cat person. Tea drinker. Night owl.', 'Trying to read more and scroll less.', 'Making the world a little more colorful.',
    ],

    // ---- Phase 1 mock users, kept so the UI keeps showing familiar faces. [key, name, username, job, location, bio]
    'mock_users' => [
        ['yasmin', 'Yasmin Adel', 'yasmin.adel', 'Product Designer', 'Alexandria, Egypt', 'Product designer who loves purple skies, strong coffee and good typography.'],
        ['sarah', 'Sarah Ahmed', 'sarah.ahmed', 'Photographer', 'Cairo, Egypt', 'Photographer chasing golden hour across Cairo rooftops.'],
        ['dina', 'Dina Mahmoud', 'dina.mahmoud', 'Frontend Developer', 'Giza, Egypt', 'Frontend developer. Laravel, Tailwind and way too many tabs.'],
        ['ali', 'Ali Hassan', 'ali.hassan', 'Security Analyst', 'Cairo, Egypt', 'Security analyst by day, CTF player by night.'],
        ['rana', 'Rana Gamal', 'rana.gamal', 'Data Science Student', 'Mansoura, Egypt', 'Data science student. Always learning something new.'],
        ['mona', 'Mona Khaled', 'mona.khaled', 'Florist', 'Alexandria, Egypt', 'Florist and plant mom. Flowers make everything better.'],
        ['omar', 'Omar Tarek', 'omar.tarek', 'Illustrator', 'Dahab, Egypt', 'Sunsets, sketchbooks and slow mornings.'],
        ['nour', 'Nour Elshamy', 'nour.elshamy', 'Marketing Specialist', 'Cairo, Egypt', 'Cat person. Marketing nerd. Weekend baker.'],
        ['karim', 'Karim Mansour', 'karim.mansour', 'Backend Engineer', 'Cairo, Egypt', 'Backend engineer building things that scale.'],
        ['hana', 'Hana Fathy', 'hana.fathy', 'UX Researcher', 'Alexandria, Egypt', 'UX researcher. Curious about how people think.'],
        ['youssef', 'Youssef Nabil', 'youssef.nabil', 'Hiking Guide', 'Sinai, Egypt', 'Mountains, trails and a good camera.'],
        ['salma', 'Salma Reda', 'salma.reda', 'Librarian', 'Tanta, Egypt', 'Book lover. Currently reading three novels at once.'],
        ['mostafa', 'Mostafa Zaki', 'mostafa.zaki', 'DevOps Engineer', 'Cairo, Egypt', 'DevOps engineer. Automate everything.'],
        ['laila', 'Laila Hossam', 'laila.hossam', 'Travel Writer', 'Hurghada, Egypt', 'Travel writer. 31 countries and counting.'],
    ],

    // ---- Phase 1 mock posts: [author key, hours ago, visibility, image, body, hashtags]
    'mock_posts' => [
        ['sarah', 2, 'public', 'sunset', 'Good vibes only ✨💜', ['Photography']],
        ['dina', 4, 'public', 'workspace', 'Finally shipped my first Laravel + Tailwind project. Blade components are such a joy once the design system is in place. Any tips on structuring reusable components?', ['TechLife', 'Laravel']],
        ['youssef', 6, 'friends', 'mountains', 'Sunrise above the clouds in Sinai. Worth every step of the climb ⛰️', ['Hiking', 'TravelEgypt']],
        ['ali', 8, 'public', null, 'Reminder: turn on two-factor authentication everywhere you can. It takes two minutes and blocks the vast majority of account takeovers. 🔐', ['CyberSecurity']],
        ['mona', 26, 'public', 'flowers', 'Fresh flowers for the weekend market. Come say hi if you are around Alexandria! 🌸', ['Flowers']],
        ['laila', 28, 'public', 'dunes', 'Siwa dunes at golden hour. The silence out here is something else.', ['TravelEgypt', 'Siwa']],
        ['omar', 50, 'public', 'ocean', 'Quiet evening by the sea. Sometimes the best plan is no plan.', ['DreamBig']],
        ['salma', 74, 'friends', 'forest', 'Weekend reading list is ready. What was the last book that kept you up past midnight? 📚', ['Books']],
        ['yasmin', 98, 'public', 'workspace', 'Moodboard for the new ConnectSphere design system is done. Purple, but make it calm 💜', ['ConnectSphere', 'TechLife']],
        ['yasmin', 170, 'friends', 'night', 'Late night walk on the Corniche. Alexandria after dark is a different city.', ['Alexandria']],
    ],

    // ---- Post building blocks by category
    'post_openings' => ['', '', '', 'Quick update: ', 'Small win today. ', 'Not sure why, but ', 'Honest thought: ', 'Weekend mood. ', 'Throwback. ', 'Feeling grateful. ', 'Hot take: ', 'Today I learned something. '],
    'post_closings' => ['', '', '', ' What do you think?', ' Anyone else feel this way?', ' Would love your thoughts.', ' More soon!', ' Tag someone who needs to see this.', ' Sharing in case it helps someone.', ' Back to work now. ☕', ' Have a great week, everyone!', ' Recommendations welcome.'],
    'post_bodies' => [
        'tech' => [
            'Spent the evening refactoring a messy controller into small, testable actions. Future me will be thankful.',
            'Learning how database indexes really work changed the way I write queries.',
            'Our team finally automated the deployment pipeline. Zero manual steps, zero Friday-night stress.',
            'Reading about relational modeling today: a clean ERD saves hours of debugging later.',
            'Tailwind plus reusable Blade components is the combination I did not know I needed.',
            'Just passed my first CTF challenge on web exploitation. Tiny win, huge motivation. 🚩',
            'Rotate your passwords, enable two-factor authentication and please stop reusing the same one everywhere.',
            'Pair programming session today turned a three-day bug into a thirty-minute fix.',
            'Wrote my first unit tests for the project and caught a bug immediately. Worth it.',
            'Dark mode is not a feature, it is a lifestyle.',
            'Anyone else keeping a learning journal for code? Mine has saved me so many times.',
            'Normalization finally clicked for me today: every non-key column should describe the key, the whole key and nothing but the key.',
        ],
        'photos' => [
            'Golden hour never disappoints. Cairo skyline from the rooftop. 📷',
            'Shot this on my phone and I am still impressed by how the colors came out.',
            'Early morning light, empty streets, and a camera. Best therapy.',
            'Experimenting with long exposure by the Nile tonight.',
            'Found a new spot for sunset photography. Not telling where yet. 😉',
            'Black and white edit of yesterday’s walk through old Cairo.',
            'The sky did something special this evening.',
            'Reflections after the rain. Everything looks better wet.',
        ],
        'travel' => [
            'Just got back from the Red Sea. Crystal clear water and zero stress. 🌊',
            'The road to Siwa is long, but the stars at night make up for every kilometer.',
            'Luxor never gets old. Every corner has a story that is thousands of years old.',
            'Sunrise on top of Mount Sinai. Cold, exhausted and absolutely happy.',
            'Weekend escape to Dahab. Slow mornings, snorkeling and good food.',
            'Aswan by felucca at sunset is something everyone should experience once.',
            'Packing list for a weekend trip: camera, charger, good shoes and an open mind.',
            'The desert is quiet in a way the city never is.',
        ],
        'life' => [
            'Slow Friday morning with coffee and nothing on the calendar.',
            'Spent the afternoon rearranging my room and found three books I forgot I owned.',
            'Grateful for friends who show up without being asked.',
            'Tried a new bread recipe today. It was edible, which counts as a success.',
            'Rainy day in Alexandria means tea, blankets and a good playlist.',
            'Small reminder to drink water and take breaks. You are doing better than you think.',
            'Started journaling again. Ten minutes a day is already making a difference.',
            'New plant, new energy. My balcony is slowly becoming a jungle. 🌿',
        ],
        'food' => [
            'Homemade koshari night. Nothing beats it, no debate.',
            'Tested a new falafel spot downtown and the verdict is: back next week.',
            'Baked a batch of basbousa for the family gathering. Gone in ten minutes.',
            'Fresh mango season is the best season. 🥭',
            'Experimenting with a healthier version of ful medames. Still tastes like home.',
            'Breakfast by the sea: eggs, fresh bread and strong tea.',
        ],
        'books' => [
            'Finished a novel I could not put down. Already looking for the next one.',
            'Currently reading three books at once. Do not judge me.',
            'A good book recommendation is worth more than any advertisement.',
            'Library day! Came home with way too many books again. 📚',
            'Re-reading a childhood favorite and it hits differently as an adult.',
            'Anyone up for starting an online book club this month?',
        ],
        'fitness' => [
            'Finished my first 10K run today. Legs are done, spirit is not. 🏃',
            'Morning workout done before sunrise. That is my flex.',
            'Consistency beats intensity. Day 30 of my routine and still going.',
            'Trying yoga for the first time. Humbling, to say the least.',
            'Rest days are part of training. Taking mine seriously today.',
            'Early morning swim and the pool was all mine.',
        ],
    ],
    'category_hashtags' => [
        'tech' => ['TechLife', 'Laravel', 'CyberSecurity', 'Coding', 'WebDev', 'Databases', 'OpenSource', 'DreamBig'],
        'photos' => ['Photography', 'GoldenHour', 'CairoLife', 'ConnectSphere'],
        'travel' => ['TravelEgypt', 'Siwa', 'RedSea', 'Hiking', 'Dahab', 'Luxor'],
        'life' => ['DreamBig', 'GoodVibes', 'Alexandria', 'Gratitude', 'Weekend'],
        'food' => ['Foodie', 'EgyptianFood', 'Homemade'],
        'books' => ['Books', 'BookClub', 'Reading'],
        'fitness' => ['Fitness', 'Running', 'Wellness'],
    ],
    'category_images' => [
        'tech' => ['workspace', 'night'], 'photos' => ['sunset', 'night', 'ocean', 'flowers'], 'travel' => ['mountains', 'dunes', 'ocean', 'forest'],
        'life' => ['flowers', 'forest', 'ocean'], 'food' => ['flowers', 'sunset'], 'books' => ['forest', 'workspace'], 'fitness' => ['ocean', 'mountains', 'forest'],
    ],
    'image_alt' => [
        'sunset' => 'Sunset over a city skyline', 'night' => 'City lights at night', 'ocean' => 'Calm sea under a moonlit sky', 'flowers' => 'A bouquet of colorful flowers',
        'mountains' => 'Mountains at sunrise', 'dunes' => 'Desert dunes at golden hour', 'forest' => 'Pine forest at dusk', 'workspace' => 'A developer workspace with code on screen',
    ],

    // ---- Comments
    'comments_general' => [
        'Love this!', 'This is so good 😍', 'Congrats! Well deserved.', 'Needed to hear this today, thank you.', 'Haha, same here.', 'Great shot!', 'Wow, amazing.',
        'Totally agree with you.', 'This made my day ❤️', 'Where is this?', 'Can you share more details?', 'Beautiful 💜', 'Keep it up!', 'So true.', 'Thanks for sharing!',
        'I can relate to this a lot.', 'Looks great, well done!', 'Count me in next time.', 'Mashallah, this is lovely.', 'Absolutely!', 'Haven’t seen this before, thanks.',
        'This is exactly what I was looking for.', 'Brilliant idea.', 'Sending good vibes your way.', 'Let’s catch up soon!',
    ],
    'comments_by_category' => [
        'tech' => ['Which framework are you using?', 'Please write a tutorial on this!', 'Great tip, saving it for later.', 'Tests first, always. Great point.', 'Had the same bug last week. Painful.', 'Can you share the repo?'],
        'photos' => ['Which lens did you use?', 'The colors are unreal!', 'What camera is this?', 'Frame-worthy.', 'The light here is perfect.', 'Please share the editing preset.'],
        'travel' => ['Adding this to my bucket list.', 'How long did the trip take?', 'Which month is best to visit?', 'Take me with you next time!', 'The views must have been unreal.', 'Any hotel recommendations?'],
        'life' => ['Slow mornings are the best mornings.', 'Take care of yourself!', 'Sounds like a perfect day.', 'We need to meet up soon.', 'You always find the good in things.', 'Love the energy!'],
        'food' => ['Recipe please!', 'Now I am hungry.', 'Save me a plate!', 'That looks delicious.', 'Where is this place?', 'Mom’s recipe is unbeatable.'],
        'books' => ['What is the title?', 'Adding it to my reading list.', 'I loved that book too!', 'Count me in for the book club.', 'No spoilers please! 😄', 'Libraries are magic.'],
        'fitness' => ['You inspire me!', 'What is your routine?', 'Proud of you!', 'Consistency is everything.', 'Let’s run together next weekend.', 'Day 1 for me tomorrow.'],
    ],
    'replies' => ['Thank you so much! 🙏', 'Haha exactly!', 'Will do, stay tuned.', 'I will send you the details.', 'Appreciate it!', 'Sure, let’s talk soon.', 'You are too kind.', 'Right?! I could not believe it either.', 'Thanks, that means a lot.', 'Absolutely, DM me.'],

    // ---- Stories
    'story_captions' => ['Good morning ☀️', 'Weekend mode', 'Sunset therapy', 'Coffee break', 'Golden hour', 'Quiet night', 'New day, new plans', 'Feeling creative', 'On the road', 'Little things', 'Vibes', 'Study session', 'Sea breeze', 'Lazy Friday', null, null, null, null],
    'story_images' => ['sunset', 'flowers', 'ocean', 'mountains', 'dunes', 'night', 'forest'],

    // ---- Messaging
    'chat_openers' => ['Hey! How are you?', 'Are you free this weekend?', 'Did you see the new post?', 'Good morning!', 'Quick question for you.', 'Long time no talk!', 'Hi! Hope your day is going well.', 'Can I ask you something?'],
    'chat_lines' => [
        'Sure, tell me.', 'Doing great, thanks! You?', 'Yes, let’s do it.', 'Not sure yet, I will let you know.', 'That sounds like a plan.', 'Haha, no way!', 'Send me the details.', 'Let me check and get back to you.',
        'I just finished work, finally.', 'Where should we meet?', 'Around 6 works for me.', 'Perfect, see you then.', 'Thanks a lot for your help!', 'I will send the photos tonight.', 'Sounds good to me 👍',
        'Can you share the file again?', 'On my way!', 'That was so much fun.', 'We should do this more often.', 'Let’s talk about it tomorrow.', 'Great idea, I am in.', 'Give me five minutes.', 'No worries at all.',
    ],
    'chat_closers' => ['Talk soon!', 'Catch you later 👋', 'Thanks again!', 'Good night!', 'See you tomorrow.', 'Take care!', 'Will message you tomorrow.'],
    'group_chat_titles' => ['Weekend Plans', 'Project Team', 'Study Group', 'Photo Walk Crew', 'Family Updates', 'Book Club Planning'],
    'group_chat_lines' => [
        'Who is joining on Friday?', 'I can bring snacks 🍿', 'Let’s decide on a time by tonight.', 'I will create a shared folder.', 'Reminder: meeting at 5.', 'Anyone has the notes from last time?',
        'Count me in!', 'I might be a bit late.', 'Great, thanks everyone.', 'Location sent, please check.', 'Can we move it to Saturday?', 'Works for me.', 'Voting for the second option.', 'See you all there!',
    ],

    // Scripted chats for the demo user (matches the Phase 1 Messages page). [other key, [[who, text], ...]]
    'yasmin_chats' => [
        ['sarah', [['them', 'Hey! Loved your moodboard 💜'], ['me', 'Thank you! Your sunset shot gave me the colors.'], ['them', 'Haha, glad it helped. Want the raw files?'], ['me', 'Yes please!'], ['them', 'Sending the raw files tonight 📷']]],
        ['dina', [['me', 'Almost done with the post card component.'], ['them', 'Nice! Did you push the Blade components?'], ['me', 'Almost, finishing the post card.'], ['them', 'No rush, ping me when it is ready.']]],
        ['ali', [['them', 'Check out this CTF write-up'], ['me', 'Reading it now.'], ['them', 'The SQL injection part is great.'], ['me', 'Thanks for sharing it!']]],
        ['rana', [['me', 'Here are the lecture notes.'], ['them', 'Thanks for the notes!'], ['me', 'Anytime. Good luck with the exam!']]],
        ['omar', [['them', 'Sunset tomorrow at 5?'], ['me', 'Count me in.'], ['them', 'Perfect, I will bring the camera.']]],
    ],
];
