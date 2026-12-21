<?php

/*
|--------------------------------------------------------------------------
| ConnectSphere — Phase 1 mock data
|--------------------------------------------------------------------------
| Frontend-only sample data. Phase 2 replaces every `config('mock.*')`
| call in the Blade pages with real Eloquent data from controllers.
*/

$users = [
    'yasmin'  => ['Yasmin Adel',     'yasmin.adel',  'Product designer who loves purple skies, strong coffee and good typography.', 'Alexandria, Egypt', 'Product Designer', 0],
    'sarah'   => ['Sarah Ahmed',     'sarah.ahmed',  'Photographer chasing golden hour across Cairo rooftops.', 'Cairo, Egypt', 'Photographer', 8],
    'dina'    => ['Dina Mahmoud',    'dina.mahmoud', 'Frontend developer. Laravel, Tailwind and way too many tabs.', 'Giza, Egypt', 'Frontend Developer', 12],
    'ali'     => ['Ali Hassan',      'ali.hassan',   'Security analyst by day, CTF player by night.', 'Cairo, Egypt', 'Security Analyst', 20],
    'rana'    => ['Rana Gamal',      'rana.gamal',   'Data science student. Always learning something new.', 'Mansoura, Egypt', 'Data Science Student', 15],
    'mona'    => ['Mona Khaled',     'mona.khaled',  'Florist and plant mom. Flowers make everything better.', 'Alexandria, Egypt', 'Florist', 5],
    'omar'    => ['Omar Tarek',      'omar.tarek',   'Sunsets, sketchbooks and slow mornings.', 'Dahab, Egypt', 'Illustrator', 9],
    'nour'    => ['Nour Elshamy',    'nour.elshamy', 'Cat person. Marketing nerd. Weekend baker.', 'Cairo, Egypt', 'Marketing Specialist', 7],
    'karim'   => ['Karim Mansour',   'karim.mansour','Backend engineer building things that scale.', 'Cairo, Egypt', 'Backend Engineer', 11],
    'hana'    => ['Hana Fathy',      'hana.fathy',   'UX researcher. Curious about how people think.', 'Alexandria, Egypt', 'UX Researcher', 6],
    'youssef' => ['Youssef Nabil',   'youssef.nabil','Mountains, trails and a good camera.', 'Sinai, Egypt', 'Hiking Guide', 14],
    'salma'   => ['Salma Reda',      'salma.reda',   'Book lover. Currently reading three novels at once.', 'Tanta, Egypt', 'Librarian', 4],
    'mostafa' => ['Mostafa Zaki',    'mostafa.zaki', 'DevOps engineer. Automate everything.', 'Cairo, Egypt', 'DevOps Engineer', 17],
    'laila'   => ['Laila Hossam',    'laila.hossam', 'Travel writer. 31 countries and counting.', 'Hurghada, Egypt', 'Travel Writer', 3],
];
foreach ($users as $key => $u) {
    $users[$key] = [
        'key' => $key, 'name' => $u[0], 'handle' => $u[1], 'bio' => $u[2], 'location' => $u[3],
        'job' => $u[4], 'mutual' => $u[5], 'avatar' => $key . '.svg',
    ];
}

$comments = fn (array $rows) => array_map(fn ($r) => ['user' => $r[0], 'text' => $r[1], 'time' => $r[2], 'likes' => $r[3] ?? 0], $rows);

$posts = [
    ['id' => 1, 'user' => 'sarah', 'time' => '2h ago', 'privacy' => 'public', 'category' => 'photos',
     'text' => 'Good vibes only ✨💜', 'image' => 'sunset', 'reactions' => 248, 'shares' => 18,
     'comments' => $comments([['dina', 'This light is unreal! Which lens did you use?', '1h', 6], ['omar', 'Cairo never gets old 😍', '58m', 3], ['rana', 'Saving this one for my wallpaper.', '40m', 1]]),
     'comments_count' => 42],
    ['id' => 2, 'user' => 'dina', 'time' => '4h ago', 'privacy' => 'public', 'category' => 'tech',
     'text' => "Finally shipped my first Laravel + Tailwind project. Blade components are such a joy once the design system is in place. Any tips on structuring reusable components?", 'image' => 'workspace', 'reactions' => 134, 'shares' => 9,
     'comments' => $comments([['karim', 'Keep them small and give each one a single job. Anonymous components are great.', '3h', 11], ['hana', 'Congrats! Would love to see the final UI.', '2h', 2]]),
     'comments_count' => 27],
    ['id' => 3, 'user' => 'youssef', 'time' => '6h ago', 'privacy' => 'friends', 'category' => 'travel',
     'text' => 'Sunrise above the clouds in Sinai. Worth every step of the climb ⛰️', 'image' => 'mountains', 'reactions' => 312, 'shares' => 41,
     'comments' => $comments([['laila', 'Adding this to my bucket list right now.', '5h', 8], ['mona', 'The colors!!', '4h', 2]]),
     'comments_count' => 58],
    ['id' => 4, 'user' => 'ali', 'time' => '8h ago', 'privacy' => 'public', 'category' => 'tech',
     'text' => "Reminder: turn on two-factor authentication everywhere you can. It takes two minutes and blocks the vast majority of account takeovers. 🔐 #CyberSecurity", 'image' => null, 'reactions' => 421, 'shares' => 96,
     'comments' => $comments([['mostafa', 'And please use a password manager!', '7h', 14], ['rana', 'Just enabled it on all my accounts, thanks Ali.', '6h', 5]]),
     'comments_count' => 63],
    ['id' => 5, 'user' => 'mona', 'time' => 'Yesterday', 'privacy' => 'public', 'category' => 'life',
     'text' => 'Fresh flowers for the weekend market. Come say hi if you are around Alexandria! 🌸', 'image' => 'flowers', 'reactions' => 187, 'shares' => 12,
     'comments' => $comments([['nour', 'Saving a bouquet for me please 💐', '20h', 4]]),
     'comments_count' => 19],
    ['id' => 6, 'user' => 'laila', 'time' => 'Yesterday', 'privacy' => 'public', 'category' => 'travel',
     'text' => 'Siwa dunes at golden hour. The silence out here is something else.', 'image' => 'dunes', 'reactions' => 276, 'shares' => 33,
     'comments' => $comments([['sarah', 'Incredible frame, Laila.', '21h', 5], ['youssef', 'Siwa is next on my list.', '19h', 2]]),
     'comments_count' => 31],
    ['id' => 7, 'user' => 'omar', 'time' => '2 days ago', 'privacy' => 'public', 'category' => 'photos',
     'text' => 'Quiet evening by the sea. Sometimes the best plan is no plan.', 'image' => 'ocean', 'reactions' => 154, 'shares' => 7,
     'comments' => $comments([['nour', 'Needed this today.', '1d', 3]]),
     'comments_count' => 12],
    ['id' => 8, 'user' => 'salma', 'time' => '3 days ago', 'privacy' => 'friends', 'category' => 'life',
     'text' => "Weekend reading list is ready. What was the last book that kept you up past midnight? 📚", 'image' => 'forest', 'reactions' => 96, 'shares' => 4,
     'comments' => $comments([['hana', "'The Midnight Library', no regrets.", '2d', 6], ['yasmin', 'Adding yours to my list!', '2d', 1]]),
     'comments_count' => 24],
    ['id' => 9, 'user' => 'yasmin', 'time' => '4 days ago', 'privacy' => 'public', 'category' => 'tech',
     'text' => 'Moodboard for the new ConnectSphere design system is done. Purple, but make it calm 💜', 'image' => 'workspace', 'reactions' => 143, 'shares' => 11,
     'comments' => $comments([['dina', 'The palette is gorgeous.', '4d', 7], ['sarah', 'Love the glow on the buttons.', '4d', 2]]),
     'comments_count' => 17],
    ['id' => 10, 'user' => 'yasmin', 'time' => '1 week ago', 'privacy' => 'friends', 'category' => 'photos',
     'text' => 'Late night walk on the Corniche. Alexandria after dark is a different city.', 'image' => 'night', 'reactions' => 88, 'shares' => 3,
     'comments' => $comments([['omar', 'Take me there next time!', '6d', 1]]),
     'comments_count' => 9],
];

$stories = [
    ['user' => 'sarah', 'image' => 'sunset'],
    ['user' => 'mona', 'image' => 'flowers'],
    ['user' => 'omar', 'image' => 'ocean'],
    ['user' => 'nour', 'image' => 'forest'],
    ['user' => 'youssef', 'image' => 'mountains'],
    ['user' => 'laila', 'image' => 'dunes'],
    ['user' => 'ali', 'image' => 'night'],
];

$groups = [
    ['slug' => 'cyber-defenders', 'name' => 'Cyber Defenders', 'category' => 'tech', 'members' => 12480, 'cover' => 'cover1.svg', 'joined' => true,
     'about' => 'A community for security enthusiasts, students and professionals sharing news, tools and CTF write-ups.', 'rules' => ['Be respectful and constructive.', 'No sharing of live exploits or private data.', 'Credit original authors when posting.']],
    ['slug' => 'laravel-egypt', 'name' => 'Laravel Developers Egypt', 'category' => 'tech', 'members' => 8230, 'cover' => 'cover2.svg', 'joined' => true,
     'about' => 'Laravel, Blade, Tailwind and everything in between. Ask questions, share packages and help each other ship.', 'rules' => ['Search before asking.', 'Share code as text, not screenshots.', 'No job spam outside the weekly thread.']],
    ['slug' => 'cairo-photographers', 'name' => 'Cairo Photographers', 'category' => 'creative', 'members' => 5410, 'cover' => 'cover4.svg', 'joined' => false,
     'about' => 'Street, landscape and portrait photography from across Egypt. Weekly photo walks and monthly challenges.', 'rules' => ['Only post your own work.', 'Constructive critique only.', 'Ask before posting identifiable people.']],
    ['slug' => 'book-lovers', 'name' => 'Book Lovers Club', 'category' => 'lifestyle', 'members' => 3920, 'cover' => 'cover5.svg', 'joined' => false,
     'about' => 'One book a month, honest reviews and plenty of recommendations. Fiction, non-fiction and everything between.', 'rules' => ['Mark spoilers clearly.', 'Be kind in reviews.', 'No piracy links.']],
    ['slug' => 'travel-egypt', 'name' => 'Travel Egypt', 'category' => 'lifestyle', 'members' => 9760, 'cover' => 'cover3.svg', 'joined' => false,
     'about' => 'Hidden gems, trip reports and practical tips for exploring Egypt, from Siwa to Sinai.', 'rules' => ['Share honest experiences.', 'No unverified safety claims.', 'Respect local communities.']],
    ['slug' => 'ux-designers', 'name' => 'UI/UX Designers', 'category' => 'creative', 'members' => 6105, 'cover' => 'cover6.svg', 'joined' => true,
     'about' => 'Design critiques, case studies and tooling talk for people who care how things look and feel.', 'rules' => ['Give actionable feedback.', 'Show your process, not only the result.', 'No unsolicited self-promotion.']],
];

$notifications = [
    ['id' => 1, 'type' => 'like',    'user' => 'sarah',   'text' => 'liked your post', 'time' => '2 min ago', 'unread' => true],
    ['id' => 2, 'type' => 'comment', 'user' => 'dina',    'text' => 'commented: “Love this layout!”', 'time' => '18 min ago', 'unread' => true],
    ['id' => 3, 'type' => 'friend',  'user' => 'karim',   'text' => 'sent you a friend request', 'time' => '1 hour ago', 'unread' => true],
    ['id' => 4, 'type' => 'mention', 'user' => 'hana',    'text' => 'mentioned you in a comment', 'time' => '3 hours ago', 'unread' => true],
    ['id' => 5, 'type' => 'group',   'user' => 'mostafa', 'text' => 'invited you to join Cyber Defenders', 'time' => '5 hours ago', 'unread' => true],
    ['id' => 6, 'type' => 'like',    'user' => 'omar',    'text' => 'and 12 others liked your photo', 'time' => 'Yesterday', 'unread' => false],
    ['id' => 7, 'type' => 'friend',  'user' => 'rana',    'text' => 'accepted your friend request', 'time' => 'Yesterday', 'unread' => false],
    ['id' => 8, 'type' => 'comment', 'user' => 'nour',    'text' => 'replied to your comment', 'time' => '2 days ago', 'unread' => false],
    ['id' => 9, 'type' => 'mention', 'user' => 'ali',     'text' => 'tagged you in a post', 'time' => '3 days ago', 'unread' => false],
];

$topics = [
    ['tag' => 'TechLife', 'posts' => '128K'], ['tag' => 'CyberSecurity', 'posts' => '87K'],
    ['tag' => 'DreamBig', 'posts' => '72K'], ['tag' => 'ConnectSphere', 'posts' => '61K'],
];

$conversations = [
    ['user' => 'sarah',   'last' => 'Sending the raw files tonight 📷', 'time' => '2m', 'unread' => 2],
    ['user' => 'dina',    'last' => 'Did you push the Blade components?', 'time' => '1h', 'unread' => 1],
    ['user' => 'ali',     'last' => 'Check out this CTF write-up', 'time' => '3h', 'unread' => 0],
    ['user' => 'rana',    'last' => 'Thanks for the notes!', 'time' => 'Yesterday', 'unread' => 0],
    ['user' => 'omar',    'last' => 'Sunset tomorrow at 5?', 'time' => 'Mon', 'unread' => 0],
];

return compact('users', 'posts', 'stories', 'groups', 'notifications', 'topics', 'conversations') + [
    'me' => 'yasmin',
    'suggested' => ['dina', 'ali', 'rana'],
    'friends' => ['sarah', 'dina', 'omar', 'mona', 'nour', 'youssef', 'karim', 'hana', 'rana', 'laila'],
    'incoming' => ['karim', 'hana', 'mostafa'],
    'outgoing' => ['salma', 'ali'],
    'people_you_may_know' => ['rana', 'ali', 'salma', 'mostafa', 'laila', 'hana'],
];
