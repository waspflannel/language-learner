<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/decks')->name('home');

require __DIR__.'/access.php';
require __DIR__.'/settings.php';
require __DIR__.'/decks.php';
require __DIR__.'/import.php';
require __DIR__.'/review.php';
require __DIR__.'/generation.php';
require __DIR__.'/letters.php';
require __DIR__.'/reading.php';
require __DIR__.'/chat.php';
