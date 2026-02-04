<?php

namespace App\Controller;

use App\Entity\Note;
use App\Form\NoteType;
use App\Repository\NoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class NoteController extends AbstractController
{
    /**
     * @Route("/notes", name="app_notes_index")
     */
    public function index(Request $request, NoteRepository $noteRepository): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $search = $request->query->get('search');
        $status = $request->query->get('status');
        $category = $request->query->get('category');

        $notes = $noteRepository->findByUserAndFilters($user, $search, $status, $category);
        $categories = $noteRepository->getDistinctCategories($user);

        return $this->render('note/index.html.twig', [
            'notes' => $notes,
            'categories' => $categories,
            'search' => $search,
            'status' => $status,
            'category' => $category,
            'statuses' => Note::getStatuses(),
        ]);
    }

    /**
     * @Route("/notes/new", name="app_notes_new")
     */
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $note = new Note();
        $note->setUser($user);
        $form = $this->createForm(NoteType::class, $note);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($note);
            $entityManager->flush();

            $this->addFlash('success', 'Note created successfully!');

            return $this->redirectToRoute('app_notes_index');
        }

        return $this->render('note/new.html.twig', [
            'note' => $note,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/notes/{id}/edit", name="app_notes_edit")
     */
    public function edit(Request $request, int $id, NoteRepository $noteRepository, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $note = $noteRepository->find($id);
        if (!$note || $note->getUser() !== $user) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(NoteType::class, $note);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $note->setUpdatedAt(new \DateTimeImmutable());
            $entityManager->flush();

            $this->addFlash('success', 'Note updated successfully!');

            return $this->redirectToRoute('app_notes_index');
        }

        return $this->render('note/edit.html.twig', [
            'note' => $note,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/notes/{id}/delete", name="app_notes_delete", methods={"POST"})
     */
    public function delete(Request $request, int $id, NoteRepository $noteRepository, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $note = $noteRepository->find($id);
        if (!$note || $note->getUser() !== $user) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete' . $note->getId(), $request->request->get('_token'))) {
            $entityManager->remove($note);
            $entityManager->flush();

            $this->addFlash('success', 'Note deleted successfully!');
        }

        return $this->redirectToRoute('app_notes_index');
    }
}

