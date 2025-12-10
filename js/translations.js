const translations = {
  en: {
        home: "Home"
  },
  ar: {
        home: "الرئيسية"
  }
};

const langToggle = document.getElementById("langToggle");
const htmlTag = document.documentElement;

function setLanguage(lang) {
  // Update direction
  htmlTag.setAttribute("lang", lang);
  htmlTag.setAttribute("dir", lang === "ar" ? "rtl" : "ltr");

  // Translate all elements
  document.querySelectorAll("[data-translate]").forEach(el => {
    const key = el.getAttribute("data-translate");
    el.textContent = translations[lang][key];
  });

  // Update button text
  langToggle.textContent = lang === "ar" ? "English" : "عربي";

  // Save preference
  localStorage.setItem("language", lang);
}

// On load → load saved language or default
const savedLang = localStorage.getItem("language") || "en";
setLanguage(savedLang);

// Toggle language on button click
langToggle.addEventListener("click", () => {
  const currentLang = htmlTag.getAttribute("lang");
  setLanguage(currentLang === "en" ? "ar" : "en");
});
