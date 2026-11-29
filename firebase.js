import { initializeApp } from "https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js";
import { getAuth } from "https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js";
import { getFirestore } from "https://www.gstatic.com/firebasejs/10.12.2/firebase-firestore.js";

const firebaseConfig = {
  apiKey: "AIzaSyClNJQdHuQ_ctlLo2pOcpOq2qJ2fBq_9kQ",
  authDomain: "hirehub-f6780.firebaseapp.com",
  projectId: "hirehub-f6780",
  storageBucket: "hirehub-f6780.firebasestorage.app",
  messagingSenderId: "726475885207",
  appId: "1:726475885207:web:b5a944aba02b5532a9b7d2"
};

const app = initializeApp(firebaseConfig);
export const auth = getAuth(app);
export const db = getFirestore(app);