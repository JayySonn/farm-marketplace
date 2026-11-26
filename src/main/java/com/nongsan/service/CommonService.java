package com.nongsan.service;

import com.nongsan.entity.DanhGia;
import com.nongsan.entity.LienHe;
import com.nongsan.entity.TinHot;
import com.nongsan.repository.DanhGiaRepository;
import com.nongsan.repository.LienHeRepository;
import com.nongsan.repository.TinHotRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Service;

import java.util.List;
import java.util.Optional;

@Service
public class CommonService {

    @Autowired
    private TinHotRepository tinHotRepository;

    @Autowired
    private LienHeRepository lienHeRepository;

    @Autowired
    private DanhGiaRepository danhGiaRepository;

    public TinHot getHotNews() {
        Optional<TinHot> tin = tinHotRepository.findById(1);
        return tin.orElse(null);
    }

    public void saveContact(LienHe lienHe) {
        lienHeRepository.save(lienHe);
    }

    public List<DanhGia> getAllReviews() {
        return danhGiaRepository.findAllByOrderByNgayDGDesc();
    }
}
