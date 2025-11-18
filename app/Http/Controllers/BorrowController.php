<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\User;

class BorrowController extends Controller
{
    // Menampilkan semua data peminjaman
    public function index()
    {
        $books = Book::all();
        $users = User::whereHas('role', function ($query) {
            $query->where("name", "=", "member");
        })->get();
        $borrows = Borrow::join('books', 'borrows.book_id', '=', 'books.id')
        ->join('users', 'borrows.user_id', '=', 'users.id')
        ->select('borrows.*', 'books.title', 'users.name')
        ->get();

        return view('borrow.index', compact('books', 'users', 'borrows'));
    }

    // Menyimpan data peminjaman baru
    public function store(Request $request)
    {
        $request->validate([
            'book_id' => 'required|exists:books,id',
            'user_id' => 'required|exists:users,id',
            'qty' => 'required',
            'start_borrow' => 'required|date',
        ]);

        // Check if requested quantity exceeds available books
        $book = Book::findOrFail($request->book_id);
        if ($request->qty > $book->qty) {
            return redirect()->back()->withErrors(['qty' => 'The requested quantity exceeds the available books. Available: ' . $book->qty]);
        }

        // Calculate end_borrow as 3 days after start_borrow
        $startDate = \Carbon\Carbon::parse($request->start_borrow);
        $endDate = $startDate->copy()->addDays(3);

        Borrow::create([
            'book_id' => $request->book_id,
            'user_id' => $request->user_id,
            'qty' => $request->qty,
            'start_borrow' => $request->start_borrow,
            'end_borrow' => $endDate->toDateString(),
            'fine' => 0,
        ]);

        // Reduce the book's available quantity
        $book->qty -= $request->qty;
        $book->save();

        return redirect('/admin/borrow')->with('success', 'Peminjaman berhasil ditambahkan');
    }

    // Mengembalikan buku
    public function returnBook($id)
    {
        $borrow = Borrow::findOrFail($id);

        // Calculate fine if returned late (after 3 full days)
        $today = \Carbon\Carbon::today();
        $endDate = \Carbon\Carbon::parse($borrow->end_borrow);
        $fine = 0;

        if ($today->gt($endDate)) {
            $daysLate = $today->diffInDays($endDate);
            if ($daysLate > 3) {
                $fine = ($daysLate - 3) * 5000; // 5000 per day after 3 days late
            }
        }

        $borrow->status = 'returned';
        $borrow->return_borrow = $today->toDateString();
        $borrow->fine = $fine;
        $borrow->save();

        // Restore the book's quantity
        $book = Book::findOrFail($borrow->book_id);
        $book->qty += $borrow->qty;
        $book->save();

        return redirect()->route('borrow.index')->with('success', 'Buku berhasil dikembalikan');
    }

    // Menampilkan form edit peminjaman
    public function edit($id)
    {
        $borrow = Borrow::findOrFail($id);
        $books = Book::all();
        $users = User::whereHas('roles', function ($query) {
            $query->where("name", "=", "member");
        })->get();

        return view('borrow.edit', compact('borrow', 'books', 'users'));
    }

    // Mengupdate data peminjaman
    public function update(Request $request, $id)
    {
        $request->validate([
            'book_id' => 'required|exists:books,id',
            'user_id' => 'required|exists:users,id',
            'qty' => 'required|integer|min:1',
            'start_borrow' => 'required|date',
        ]);

        $borrow = Borrow::findOrFail($id);
        $originalQty = $borrow->qty;
        $originalBookId = $borrow->book_id;

        // Check if requested quantity exceeds available books (excluding current borrow)
        $book = Book::findOrFail($request->book_id);
        if ($request->book_id == $originalBookId) {
            // Same book, adjust for current borrow
            if ($request->qty > ($book->qty + $originalQty)) {
                return redirect()->back()->withErrors(['qty' => 'The requested quantity exceeds the available books. Available: ' . ($book->qty + $originalQty)]);
            }
        } else {
            // Different book, check new book's availability
            if ($request->qty > $book->qty) {
                return redirect()->back()->withErrors(['qty' => 'The requested quantity exceeds the available books. Available: ' . $book->qty]);
            }
        }

        // Calculate end_borrow as 3 days after start_borrow
        $startDate = \Carbon\Carbon::parse($request->start_borrow);
        $endDate = $startDate->copy()->addDays(3);

        $borrow->update([
            'book_id' => $request->book_id,
            'user_id' => $request->user_id,
            'qty' => $request->qty,
            'start_borrow' => $request->start_borrow,
            'end_borrow' => $endDate->toDateString(),
        ]);

        // Adjust book quantities
        if ($request->book_id == $originalBookId) {
            // Same book, adjust the difference
            $qtyDifference = $request->qty - $originalQty;
            $book->qty -= $qtyDifference;
        } else {
            // Different book, restore original and reduce new
            $originalBook = Book::findOrFail($originalBookId);
            $originalBook->qty += $originalQty;
            $originalBook->save();
            $book->qty -= $request->qty;
        }
        $book->save();

        return redirect('/admin/borrow')->with('success', 'Peminjaman berhasil diupdate');
    }

    // Menghapus data peminjaman
    public function destroy($id)
    {
        $borrow = Borrow::findOrFail($id);

        // Restore the book's quantity if not returned
        if ($borrow->status !== 'returned') {
            $book = Book::findOrFail($borrow->book_id);
            $book->qty += $borrow->qty;
            $book->save();
        }

        $borrow->delete();

        return redirect()->route('borrow.index')->with('success', 'Data peminjaman dihapus');
    }
}