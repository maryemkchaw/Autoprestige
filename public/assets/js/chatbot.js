const chatbotPanel = document.getElementById("chatbot-panel");
const chatbotToggle = document.getElementById("chatbot-toggle");
const chatbotClose = document.getElementById("chatbot-close");
const chatbotForm = document.getElementById("chatbot-form");
const chatbotInput = document.getElementById("chatbot-input");
const chatbotMessages = document.getElementById("chatbot-messages");
const boutonEnvoi = chatbotForm.querySelector("button[type='submit']");
const chatbotRoot = document.querySelector(".chatbot");
let repriseCommandeTentee = false;

function ajouterMessage(texte, classe, actions) {
    const message = document.createElement("div");
    message.className = "chatbot-message " + classe;

    const contenu = document.createElement("p");
    contenu.className = "mb-0";
    contenu.textContent = texte;
    message.appendChild(contenu);

    if (Array.isArray(actions) && actions.length > 0) {
        const zoneActions = document.createElement("div");
        zoneActions.className = "chatbot-actions";
        actions.forEach((action) => {
            if (!action || typeof action.label !== "string") {
                return;
            }
            if (action.type === "link" && action.action === "connexion") {
                const lien = document.createElement("a");
                lien.className = "btn btn-sm btn-outline-dark";
                lien.href = "index.php?controller=auth&action=connexion&msg=commande";
                lien.textContent = action.label;
                zoneActions.appendChild(lien);
            } else if (action.type === "link" && action.action === "inscription") {
                const lien = document.createElement("a");
                lien.className = "btn btn-sm btn-outline-dark";
                lien.href = "index.php?controller=auth&action=inscription";
                lien.textContent = action.label;
                zoneActions.appendChild(lien);
            } else if (action.type === "button"
                && ["choisir_voiture", "confirmer_commande", "annuler_selection"].includes(action.action)) {
                const bouton = document.createElement("button");
                bouton.type = "button";
                bouton.className = "btn btn-sm btn-outline-dark chatbot-action";
                bouton.dataset.chatAction = action.action;
                if (Number.isInteger(action.code) && action.code > 0) {
                    bouton.dataset.code = String(action.code);
                }
                bouton.textContent = action.label;
                zoneActions.appendChild(bouton);
            }
        });
        if (zoneActions.childElementCount > 0) {
            message.appendChild(zoneActions);
        }
    }

    chatbotMessages.appendChild(message);
    chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
    return contenu;
}

async function demanderChatbot(donnees) {
    const token = document.getElementById("chatbot-csrf-token").value;
    let response;
    try {
        response = await fetch("index.php?controller=chatbot&action=repondre", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ ...donnees, _token: token })
        });
    } catch {
        throw new Error("Impossible de joindre le chatbot. Vérifiez votre connexion.");
    }

    let resultat;
    try {
        resultat = await response.json();
    } catch {
        throw new Error("Le serveur a renvoyé une réponse invalide. Réessayez plus tard.");
    }

    if (!resultat || typeof resultat !== "object") {
        throw new Error("Le serveur a renvoyé une réponse invalide. Réessayez plus tard.");
    }
    if (!response.ok || typeof resultat.reponse !== "string") {
        const erreur = typeof resultat.erreur === "string"
            ? resultat.erreur
            : "Le chatbot est temporairement indisponible.";
        throw new Error(erreur);
    }
    return resultat;
}

function ouvrirChatbot(ouvert) {
    chatbotPanel.hidden = !ouvert;
    chatbotToggle.setAttribute("aria-expanded", String(ouvert));
    if (ouvert) {
        chatbotInput.focus();
        if (!repriseCommandeTentee && chatbotRoot.dataset.reprendreCommande === "1") {
            repriseCommandeTentee = true;
            traiterRequete({ action: "reprendre_commande" }, "Reprendre ma demande de commande");
        }
    }
}

async function traiterRequete(donnees, libelleQuestion) {
    ajouterMessage(libelleQuestion, "chatbot-question");
    chatbotInput.disabled = true;
    boutonEnvoi.disabled = true;
    chatbotMessages.querySelectorAll(".chatbot-action").forEach((bouton) => {
        bouton.disabled = true;
    });
    const messageAttente = ajouterMessage("Je recherche les informations du catalogue…", "chatbot-answer");
    let actionsDisponibles = null;

    try {
        const resultat = await demanderChatbot(donnees);
        messageAttente.textContent = resultat.reponse;
        if (Array.isArray(resultat.actions) && resultat.actions.length > 0) {
            actionsDisponibles = ajouterMessage(
                "Que souhaitez-vous faire ?",
                "chatbot-answer",
                resultat.actions
            ).parentElement;
        }
    } catch (erreur) {
        messageAttente.textContent = erreur.message;
        messageAttente.parentElement.classList.add("chatbot-error");
    } finally {
        chatbotInput.disabled = false;
        boutonEnvoi.disabled = false;
        if (actionsDisponibles) {
            actionsDisponibles.querySelectorAll(".chatbot-action").forEach((bouton) => {
                bouton.disabled = false;
            });
        }
        chatbotInput.focus();
    }
}

chatbotToggle.addEventListener("click", () => ouvrirChatbot(chatbotPanel.hidden));
chatbotClose.addEventListener("click", () => ouvrirChatbot(false));
chatbotForm.addEventListener("submit", (event) => {
    event.preventDefault();
    const question = chatbotInput.value.trim();
    if (!question) {
        return;
    }
    chatbotInput.value = "";
    traiterRequete({ action: "question", question: question }, question);
});

chatbotMessages.addEventListener("click", (event) => {
    const bouton = event.target.closest(".chatbot-action");
    if (!bouton || bouton.disabled) {
        return;
    }
    const action = bouton.dataset.chatAction;
    const donnees = { action: action };
    if (bouton.dataset.code) {
        donnees.code = Number(bouton.dataset.code);
    }
    traiterRequete(donnees, bouton.textContent);
});
