import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter, Navigate, Route, Routes } from 'react-router'
import './index.css'
import { BASE } from './lib/paths.js'
import LandingPage from './pages/LandingPage.jsx'
import AwardsPage from './pages/AwardsPage.jsx'

createRoot(document.getElementById('root')).render(
  <StrictMode>
    <BrowserRouter basename={BASE}>
      <Routes>
        <Route path="/" element={<LandingPage key="en" lang="en" />} />
        <Route path="/bg" element={<LandingPage key="bg" lang="bg" />} />
        {/* the published folder also answers /plovdiv/bg/index.html with the Bulgarian page */}
        <Route path="/bg/index.html" element={<LandingPage key="bg" lang="bg" />} />
        {/* the Awards page (2.3.0), published as its own folders awards/ and bg/awards/ */}
        <Route path="/awards" element={<AwardsPage key="awards-en" lang="en" />} />
        <Route path="/awards/index.html" element={<AwardsPage key="awards-en" lang="en" />} />
        <Route path="/bg/awards" element={<AwardsPage key="awards-bg" lang="bg" />} />
        <Route path="/bg/awards/index.html" element={<AwardsPage key="awards-bg" lang="bg" />} />
        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </BrowserRouter>
  </StrictMode>,
)
