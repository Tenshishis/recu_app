<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ContactController extends Controller
{

    public function uploadPhoto(Request $request, Contact $contact)
{
    $request->validate([
        'photo' => ['required','image','max:4096'],
    ]);

    $path = $request->file('photo')->store('contacts', 'public');
    $url = $request->getSchemeAndHttpHost() . '/storage/' . $path; // ✅ 10.0.2.2:8000

    $contact->image()->updateOrCreate(
        ['imageable_id' => $contact->id, 'imageable_type' => Contact::class],
        ['url' => $url]
    );

    return new \App\Http\Resources\ContactResource($contact->load('image'));
}


    // GET /api/contacts
    public function index()
{
    return \App\Http\Resources\ContactResource::collection(
        \App\Models\Contact::with('image')->orderBy('full_name')->get()
    );
}


    // GET /api/contacts/{id}
    public function show($id)
{
    $contact = Contact::with('image')->findOrFail($id);
    return new ContactResource($contact);
}

    // POST /api/contacts
    public function store(Request $request)
{
    $data = $request->validate([
        'full_name' => ['required','string','max:255'],
        'phone' => ['nullable','string','max:30'],
        'email' => ['required','email','max:255','unique:contacts,email'],
    ]);

    $contact = Contact::create([
        'full_name' => $data['full_name'],
        'phone' => $data['phone'] ?? null,
        'email' => $data['email'],
    ]);

    // ✅ regresa en formato "data" + incluye photo_url (si existe)
    return new \App\Http\Resources\ContactResource($contact->load('image'));
}


    // DELETE /api/contacts/{id}
    public function destroy($id)
    {
        $contact = Contact::with('image')->findOrFail($id);

        // borrar imagen primero (opcional pero limpio)
        $contact->image()?->delete();
        $contact->delete();

        return response()->json(['message' => 'Contacto eliminado']);
    }
    
    // PUT /api/contacts/{id}
public function update(Request $request, $id)
{
    $contact = Contact::with('image')->findOrFail($id);

    $data = $request->validate([
        'full_name' => ['required','string','max:255'],
        'phone' => ['nullable','string','max:30'],
        'email' => ['required','email','max:255','unique:contacts,email,' . $contact->id],
        'photo_url' => ['nullable','string','max:2048'],
    ]);

    // actualizar contacto
    $contact->update([
        'full_name' => $data['full_name'],
        'phone' => $data['phone'] ?? null,
        'email' => $data['email'],
    ]);

    // actualizar o crear imagen polimórfica
    if (!empty($data['photo_url'])) {
        if ($contact->image) {
            $contact->image->update(['url' => $data['photo_url']]);
        } else {
            $contact->image()->create(['url' => $data['photo_url']]);
        }
    }

 return response()->json([
            'message' => 'contacto actualizado correctamente',
            'Contacto: '    => $contact,
        ], 201);
}

}
