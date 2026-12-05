<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Copy;

class TrashController extends Controller
{
    public function index()
    {
        return view('trash.index', [
            'books' => Book::onlyTrashed()->latest('deleted_at')->paginate(20, ['*'], 'books_page'),
            'copies' => Copy::onlyTrashed()->whereHas('book')->with('book')->latest('deleted_at')->paginate(20, ['*'], 'copies_page'),
        ]);
    }

    public function restoreBook(int $id)
    {
        $book = Book::onlyTrashed()->findOrFail($id);
        $book->restore();

        return redirect()->route('books.show', $book)->with('success', 'Buch wiederhergestellt.');
    }

    public function restoreCopy(int $id)
    {
        $copy = Copy::onlyTrashed()->whereHas('book')->findOrFail($id);
        $copy->restore();

        return redirect()->route('books.show', $copy->book_id)->with('success', 'Exemplar wiederhergestellt.');
    }
}
